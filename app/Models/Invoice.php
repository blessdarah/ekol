<?php

namespace App\Models;

use App\Enums\InstallmentStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Models\Concerns\BelongsToSchool;
use App\Models\Concerns\InsertsInBulk;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * amount_due is copied from the fee plan, never looked up. Balance is
 * always amount_due, less any exemption, minus payments.
 *
 * @property string $id
 * @property string|null $school_id
 * @property string $student_id
 * @property string $term_id
 * @property string $fee_plan_id
 * @property string $amount_due
 * @property Carbon $issued_on
 * @property InvoiceStatus $status
 */
class Invoice extends Model
{
    use BelongsToSchool, HasUuids, InsertsInBulk;

    protected $fillable = [
        'school_id',
        'student_id',
        'term_id',
        'fee_plan_id',
        'amount_due',
        'issued_on',
        'status',
    ];

    /**
     * An invoice belongs to its student's school, wherever it is issued.
     */
    protected static function booted(): void
    {
        static::creating(function (Invoice $invoice): void {
            $invoice->school_id ??= Student::withoutGlobalScopes()->whereKey($invoice->student_id)->value('school_id');
        });
        static::saved(function (Invoice $invoice): void {
            if ($invoice->wasRecentlyCreated || $invoice->wasChanged(['amount_due', 'issued_on'])) {
                static::syncStatuses([$invoice->id]);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'issued_on' => 'date',
            'status' => InvoiceStatus::class,
            'due_minor' => 'integer',
            'paid_minor' => 'integer',
            'balance_minor' => 'integer',
            'overdue_minor' => 'integer',
            'ledger_updated_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<Term, $this>
     */
    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    /**
     * @return BelongsTo<FeePlan, $this>
     */
    public function feePlan(): BelongsTo
    {
        return $this->belongsTo(FeePlan::class);
    }

    /**
     * @return HasMany<Installment, $this>
     */
    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class);
    }

    /**
     * @return HasMany<InvoiceLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasOne<FeeExemption, $this>
     */
    public function exemption(): HasOne
    {
        return $this->hasOne(FeeExemption::class);
    }

    /**
     * What an exemption or discount takes off the bill. A school can
     * only let go of its own fees, never of what the ministry is owed.
     */
    public function exemptedMinor(): int
    {
        $amount = Money::units((string) ($this->exemption->amount ?? 0));

        return $amount > 0 ? min($this->schoolGrossMinor(), $amount) : 0;
    }

    /**
     * What the bill charges for the fees paid at the school.
     */
    public function schoolGrossMinor(): int
    {
        return max(0, Money::units($this->amount_due) - Money::sum($this->lines->where('paid_to_ministry', true)->pluck('amount')));
    }

    /**
     * Whether part of the bill is paid on the ministry's portal.
     */
    public function hasMinistryFees(): bool
    {
        return $this->lines->contains(fn (InvoiceLine $line) => $line->paid_to_ministry);
    }

    public function exempted(): float
    {
        return Money::number($this->exemptedMinor());
    }

    /**
     * Issue an invoice with the lines it is billed for, and materialize
     * its installments from the school year's template, due on the
     * template's date (or the issue date when none is set). Without
     * lines the whole amount is billed as school fees.
     *
     * @param  list<array{fee_item_id?: string|null, name: string, position: int, is_spread: bool, amount: string, paid_to_ministry?: bool}>|null  $lines
     */
    public static function issue(
        Student $student,
        Term $term,
        FeePlan $feePlan,
        string $amountDue,
        ?string $issuedOn = null,
        ?array $lines = null,
    ): self {
        [$invoice] = static::issueMany([[
            'student' => $student, 'plan' => $feePlan, 'amount' => $amountDue, 'lines' => $lines,
        ]], $term, $issuedOn);

        return $invoice->refresh()->load(['payments', 'exemption', 'installments', 'lines']);
    }

    /**
     * Issue many invoices for a term at once. Each is settled before it
     * is written, so a whole intake is billed in a few inserts instead
     * of saving and settling every bill, line and installment in turn.
     *
     * @param  list<array{student: Student, plan: FeePlan, amount: string, lines: list<array{fee_item_id?: string|null, name: string, position: int, is_spread: bool, amount: string, paid_to_ministry?: bool}>|null}>  $bills
     * @return list<self>
     */
    public static function issueMany(array $bills, Term $term, ?string $issuedOn = null): array
    {
        $templates = [];
        $invoices = [];

        foreach ($bills as $bill) {
            $schoolId = $bill['student']->school_id;
            $templates[$schoolId] ??= FeeInstallmentTemplate::where('school_id', $schoolId)
                ->where('academic_year_id', $term->academic_year_id)
                ->orderBy('seq')
                ->get();

            $invoices[] = static::draft($bill, $term, $templates[$schoolId], $issuedOn);
        }

        DB::transaction(function () use ($invoices): void {
            static::insertPrepared($invoices);
            InvoiceLine::insertPrepared(array_merge(...array_map(fn (self $invoice) => array_values($invoice->lines->all()), $invoices)));
            Installment::insertPrepared(array_merge(...array_map(fn (self $invoice) => array_values($invoice->installments->all()), $invoices)));
        });

        return $invoices;
    }

    /**
     * A new bill with its lines, installments and ledger summary, not
     * yet written. Nothing has been paid or exempted on it.
     *
     * @param  array{student: Student, plan: FeePlan, amount: string, lines: list<array{fee_item_id?: string|null, name: string, position: int, is_spread: bool, amount: string, paid_to_ministry?: bool}>|null}  $bill
     * @param  Collection<int, FeeInstallmentTemplate>  $templates
     */
    protected static function draft(array $bill, Term $term, Collection $templates, ?string $issuedOn): self
    {
        $lines = $bill['lines'] ?? [['name' => FeeItem::TUITION, 'position' => 1, 'is_spread' => true, 'amount' => $bill['amount']]];
        $parts = static::schedule($lines, array_values($templates->map(fn (FeeInstallmentTemplate $template) => (string) $template->percent)->all()));

        $invoice = (new self([
            'school_id' => $bill['student']->school_id,
            'student_id' => $bill['student']->id,
            'term_id' => $term->id,
            'fee_plan_id' => $bill['plan']->id,
            'amount_due' => $bill['amount'],
            'issued_on' => $issuedOn ?? today()->toDateString(),
        ]))->prepareForInsert();

        $invoice->setRelation('payments', new Collection);
        $invoice->setRelation('exemption', null);
        $invoice->setRelation('lines', new Collection(array_map(fn (array $line) => (new InvoiceLine([
            'fee_item_id' => null,
            'paid_to_ministry' => false,
            ...$line,
            'invoice_id' => $invoice->id,
        ]))->prepareForInsert(), $lines)));
        $invoice->setRelation('installments', new Collection(array_map(fn (int $cents, FeeInstallmentTemplate $template) => (new Installment([
            'invoice_id' => $invoice->id,
            'seq' => $template->seq,
            'label' => "Installment {$template->seq}",
            'amount' => Money::decimal($cents),
            'due_on' => $template->due_on ?? $invoice->issued_on,
            'status' => InstallmentStatus::Pending,
        ]))->prepareForInsert(), $parts, array_slice($templates->all(), 0, count($parts)))));

        $ledger = $invoice->ledgerMinor();
        $invoice->forceFill($invoice->ledgerSummary($ledger));
        $netDue = array_column($ledger['installments'], 'amount', 'seq');

        foreach ($invoice->installments as $installment) {
            $installment->forceFill(['net_due_minor' => $netDue[$installment->seq]]);
        }

        return $invoice;
    }

    /**
     * Share a bill out over installments, in cents. Lines that are
     * spread follow each installment's percent; lines paid up front
     * land whole on the first. Cents lost to rounding go to the last
     * installment so the parts always sum to the whole.
     *
     * @param  array<int, array{is_spread: bool, amount: string|int|float, ...}>  $lines
     * @param  list<string|int|float>  $percents
     * @return list<int>
     */
    public static function schedule(array $lines, array $percents): array
    {
        $spread = 0;
        $upfront = 0;

        foreach ($lines as $line) {
            $units = Money::units((string) $line['amount']);
            $line['is_spread'] ? $spread += $units : $upfront += $units;
        }

        $parts = Money::allocate($spread, array_map(fn ($percent) => Money::units((string) $percent), $percents));

        if ($parts !== []) {
            $parts[0] += $upfront;
        }

        return $parts;
    }

    /**
     * Record a cash-office payment. Without an explicit installment the
     * payment fills the oldest unpaid installment first; when everything
     * is covered it lands as a lump-sum top-up (null installment).
     */
    public function recordPayment(
        string $amount,
        PaymentMethod|string $method,
        ?User $receivedBy = null,
        ?string $installmentId = null,
        ?string $reference = null,
        ?\DateTimeInterface $receivedAt = null,
    ): Payment {
        return DB::transaction(function () use ($amount, $method, $receivedBy, $installmentId, $reference, $receivedAt) {
            $receivedAt ??= now();
            $locked = static::lockForLedger($this->id);
            $schoolId = $locked->school_id ?? (string) $this->student()->withTrashed()->value('school_id');
            $targetId = $installmentId ?? $locked->oldestUnpaidInstallmentId();

            $payment = $this->payments()->create([
                'installment_id' => $targetId,
                'amount' => $amount,
                'method' => $method,
                'reference' => $reference,
                'received_at' => $receivedAt,
                'received_by' => $receivedBy?->id,
                'receipt_no' => Payment::nextReceipt($schoolId, $receivedAt),
            ]);

            $this->unsetRelation('payments')->refresh();

            return $payment;
        });
    }

    /**
     * Major-unit page values derived from the integer ledger.
     *
     * @return array{gross: float, exempted: float, due: float, paid: float, balance: float, overdue: float, school: array{due: float, paid: float, balance: float, overdue: float}, ministry: array{due: float, paid: float, balance: float, overdue: float}, installments: list<array{seq: int, label: string, due_on: string, amount: float, paid: float, state: string, days_late: int, school_amount: float, school_paid: float}>, items: list<array{line_id: string|null, name: string, upfront: bool, ministry: bool, billed: float, amount: float, paid: float, balance: float}>}
     */
    public function ledger(): array
    {
        $ledger = $this->ledgerMinor();

        return [
            'gross' => Money::number($ledger['gross']),
            'exempted' => Money::number($ledger['exempted']),
            'due' => Money::number($ledger['due']),
            'paid' => Money::number($ledger['paid']),
            'balance' => Money::number($ledger['balance']),
            'overdue' => Money::number($ledger['overdue']),
            'school' => array_map(Money::number(...), $ledger['school']),
            'ministry' => array_map(Money::number(...), $ledger['ministry']),
            'installments' => array_map(fn (array $part) => [
                ...$part, 'amount' => Money::number($part['amount']), 'paid' => Money::number($part['paid']),
                'school_amount' => Money::number($part['school_amount']), 'school_paid' => Money::number($part['school_paid']),
            ], $ledger['installments']),
            'items' => array_map(fn (array $item) => [
                ...$item, 'billed' => Money::number($item['billed']), 'amount' => Money::number($item['amount']),
                'paid' => Money::number($item['paid']), 'balance' => Money::number($item['balance']),
            ], $ledger['items']),
        ];
    }

    /**
     * The invoice as the bursar reads it: each installment with what
     * has been paid towards it, and each item on the bill with what
     * has gone to it. Payments fill installments in order, oldest
     * first, and inside an installment the items in their set order,
     * whatever installment a receipt was written against. Money paid to
     * the ministry only reaches the fees paid there, and money paid at
     * the school only the others.
     *
     * @return array{gross: int, exempted: int, due: int, paid: int, balance: int, overdue: int, school: array{due: int, paid: int, balance: int, overdue: int}, ministry: array{due: int, paid: int, balance: int, overdue: int}, installments: list<array{seq: int, label: string, due_on: string, amount: int, paid: int, state: string, days_late: int, school_amount: int, school_paid: int}>, items: list<array{line_id: string|null, name: string, upfront: bool, ministry: bool, billed: int, amount: int, paid: int, balance: int}>}
     */
    public function ledgerMinor(): array
    {
        $gross = Money::units($this->amount_due);
        $exempted = $this->exemptedMinor();
        $due = $gross - $exempted;
        $funds = $this->funds($this->payments);
        $lines = $this->billed();
        [$parts, $cells] = $this->shareOut($lines);
        $poured = $this->pour($cells, $lines, $funds);
        $atMinistry = array_filter($lines, fn (array $line) => $line['ministry']);
        $overdue = ['school' => 0, 'ministry' => 0];
        $rows = [];

        foreach ($parts as $index => $part) {
            $covered = array_sum($poured[$index]);
            $ministryAmount = array_sum(array_intersect_key($cells[$index], $atMinistry));
            $ministryPaid = array_sum(array_intersect_key($poured[$index], $atMinistry));
            $short = $part['amount'] - $covered;
            $late = $short > 0 && $part['due_on']->lt(today());

            if ($late) {
                $overdue['ministry'] += $ministryAmount - $ministryPaid;
                $overdue['school'] += $short - ($ministryAmount - $ministryPaid);
            }

            $rows[] = [
                'seq' => $part['seq'],
                'label' => $part['label'],
                'due_on' => $part['due_on']->toDateString(),
                'amount' => $part['amount'],
                'paid' => $covered,
                'state' => match (true) {
                    $short <= 0 => 'paid',
                    $late => 'overdue',
                    $covered > 0 => 'partial',
                    default => 'upcoming',
                },
                'days_late' => $late ? (int) $part['due_on']->diffInDays(today()) : 0,
                'school_amount' => $part['amount'] - $ministryAmount,
                'school_paid' => $covered - $ministryPaid,
            ];
        }

        $items = [];

        foreach ($lines as $key => $line) {
            $amount = array_sum(array_column($cells, $key));
            $covered = array_sum(array_column($poured, $key));

            $items[] = [
                'line_id' => $line['id'],
                'name' => $line['name'],
                'upfront' => ! $line['is_spread'],
                'ministry' => $line['ministry'],
                'billed' => $line['amount'],
                'amount' => $amount,
                'paid' => $covered,
                'balance' => max(0, $amount - $covered),
            ];
        }

        $ministryDue = $gross - $this->schoolGrossMinor();
        $sides = [];

        foreach (['school' => $due - $ministryDue, 'ministry' => $ministryDue] as $side => $owed) {
            $sides[$side] = ['due' => $owed, 'paid' => $funds[$side], 'balance' => max(0, $owed - $funds[$side]), 'overdue' => $overdue[$side]];
        }

        return [
            'gross' => $gross,
            'exempted' => $exempted,
            'due' => $due,
            'paid' => array_sum($funds),
            'balance' => $sides['school']['balance'] + $sides['ministry']['balance'],
            'overdue' => array_sum($overdue),
            ...$sides,
            'installments' => $rows,
            'items' => $items,
        ];
    }

    /**
     * How one payment was shared between the items on the bill: what
     * each item had received after it, less what it had before.
     *
     * @return list<array{name: string, amount: float}>
     */
    public function split(Payment $payment): array
    {
        $lines = $this->billed();
        [, $cells] = $this->shareOut($lines);
        $before = $this->payments
            ->filter(fn (Payment $other) => $other->id !== $payment->id
                && [$other->received_at, $other->receipt_no] < [$payment->received_at, $payment->receipt_no]);
        $earlier = $this->pour($cells, $lines, $this->funds($before));
        $after = $this->pour($cells, $lines, $this->funds([...$before, $payment]));
        $shares = [];

        foreach ($lines as $key => $line) {
            $cents = array_sum(array_column($after, $key)) - array_sum(array_column($earlier, $key));

            if ($cents > 0) {
                $shares[] = ['name' => $line['name'], 'amount' => Money::number($cents)];
            }
        }

        return $shares;
    }

    /**
     * The items on the bill, in the order money is shared out. An
     * invoice from before items existed is one line of school fees.
     *
     * @return list<array{id: string|null, name: string, is_spread: bool, amount: int, ministry: bool}>
     */
    protected function billed(): array
    {
        if ($this->lines->isEmpty()) {
            return [['id' => null, 'name' => FeeItem::TUITION, 'is_spread' => true, 'amount' => Money::units($this->amount_due), 'ministry' => false]];
        }

        return array_values($this->lines->sortBy('position')->map(fn (InvoiceLine $line) => [
            'id' => $line->id,
            'name' => $line->name,
            'is_spread' => $line->is_spread,
            'amount' => Money::units($line->amount),
            'ministry' => (bool) $line->paid_to_ministry,
        ])->all());
    }

    /**
     * What was paid on each side, in cents: at the school, and on the
     * ministry's portal.
     *
     * @param  iterable<Payment>  $payments
     * @return array{school: int, ministry: int}
     */
    protected function funds(iterable $payments): array
    {
        $funds = ['school' => 0, 'ministry' => 0];

        foreach ($payments as $payment) {
            $funds[$payment->method === PaymentMethod::MinistryPortal ? 'ministry' : 'school'] += Money::units($payment->amount);
        }

        return $funds;
    }

    /**
     * The installments as they are owed, and what each holds of each
     * item. An exemption is spread across the installments, and only
     * over the fees paid at the school.
     *
     * @param  list<array{is_spread: bool, amount: int, ministry: bool, ...}>  $lines
     * @return array{list<array{seq: int, label: string, gross: int, amount: int, due_on: Carbon}>, array<int, array<int, int>>}
     */
    protected function shareOut(array $lines): array
    {
        $parts = $this->parts();
        $cells = $this->cells($parts, $lines);
        $exempted = $this->exemptedMinor();

        if ($exempted <= 0) {
            return [$parts, $cells];
        }

        $atSchool = array_filter($lines, fn (array $line) => ! $line['ministry']);
        $ministry = array_map(fn (array $row) => array_sum(array_diff_key($row, $atSchool)), $cells);
        $allocated = Money::allocate(
            $this->schoolGrossMinor() - $exempted,
            array_map(fn (array $part, int $fixed) => max(0, $part['gross'] - $fixed), $parts, $ministry),
        );

        foreach ($parts as $index => $part) {
            $row = $cells[$index];
            $parts[$index] = [...$part, 'amount' => $allocated[$index] + $ministry[$index]];
            $cells[$index] = array_replace($row, $this->shrink(array_intersect_key($row, $atSchool), $allocated[$index]));
        }

        return [$parts, $cells];
    }

    /**
     * The installments as they were billed.
     *
     * @return list<array{seq: int, label: string, gross: int, amount: int, due_on: Carbon}>
     */
    protected function parts(): array
    {
        $gross = Money::units($this->amount_due);
        $installments = $this->installments->sortBy('seq')->values();

        return $installments->isEmpty()
            ? [['seq' => 1, 'label' => __('Annual fees'), 'gross' => $gross, 'amount' => $gross, 'due_on' => $this->issued_on]]
            : array_values($installments->map(fn (Installment $installment) => [
                'seq' => $installment->seq,
                'label' => __(':ordinal installment', ['ordinal' => static::ordinal($installment->seq, true)]),
                'gross' => Money::units($installment->amount),
                'amount' => Money::units($installment->amount),
                'due_on' => $installment->due_on,
            ])->all());

    }

    /**
     * What each installment holds of each item, in cents: a row per
     * installment, a column per line. Up-front lines sit whole in the
     * first installment; the rest of every installment is shared
     * between the spread lines by what they still have to place.
     *
     * @param  list<array{gross: int, ...}>  $parts
     * @param  list<array{is_spread: bool, amount: int, ...}>  $lines
     * @return array<int, array<int, int>>
     */
    protected function cells(array $parts, array $lines): array
    {
        $left = array_map(fn (array $line) => $line['amount'], $lines);
        $final = count($parts) - 1;
        $cells = [];

        foreach ($parts as $index => $part) {
            $room = $part['gross'];
            $row = array_fill(0, count($lines), 0);

            if ($index === $final) {
                $row = $left;
            } else {
                foreach ($lines as $key => $line) {
                    if ($index === 0 && ! $line['is_spread']) {
                        $row[$key] = min($left[$key], $room);
                        $room -= $row[$key];
                    }
                }

                $spread = array_keys(array_filter($lines, fn (array $line) => $line['is_spread']));
                $allocated = Money::allocate($room, array_map(fn (int $key) => $left[$key], $spread));

                foreach ($spread as $place => $key) {
                    $row[$key] = min($allocated[$place], $left[$key], $room);
                    $room -= $row[$key];
                }
            }

            foreach ($row as $key => $cents) {
                $left[$key] -= $cents;
            }

            $cells[] = $row;
        }

        return $cells;
    }

    /**
     * Scale a row of cents down to a smaller total, the last filled
     * cell taking what rounding leaves.
     *
     * @param  array<int, int>  $row
     * @return array<int, int>
     */
    protected function shrink(array $row, int $total): array
    {
        $whole = array_sum($row);

        if ($whole <= 0 || $total >= $whole) {
            return $row;
        }

        return array_combine(array_keys($row), Money::allocate($total, array_values($row)));
    }

    /**
     * Pour what was paid on each side over that side's cells, in order,
     * and say how much each took.
     *
     * @param  array<int, array<int, int>>  $cells
     * @param  list<array{ministry: bool, ...}>  $lines
     * @param  array{school: int, ministry: int}  $funds
     * @return array<int, array<int, int>>
     */
    protected function pour(array $cells, array $lines, array $funds): array
    {
        foreach ($cells as $index => $row) {
            foreach ($row as $key => $room) {
                $side = $lines[$key]['ministry'] ? 'ministry' : 'school';
                $cells[$index][$key] = min($funds[$side], $room);
                $funds[$side] -= $cells[$index][$key];
            }
        }

        return $cells;
    }

    /**
     * Lock an invoice row for the rest of the open transaction and load
     * what its balance is worked out from, as it stands now. Whoever
     * pays, exempts or settles against an invoice takes this first, so
     * two of them cannot both pass a balance check made before the
     * other wrote. On PostgreSQL the lock is FOR NO KEY UPDATE, as in
     * syncStatuses(): it still queues the writers behind one another
     * but does not wait on the key-share locks foreign key checks take.
     */
    public static function lockForLedger(string $id): self
    {
        $lock = DB::getDriverName() === 'pgsql' ? 'for no key update' : true;
        $invoice = static::withoutGlobalScope('school')->whereKey($id)->lock($lock)->firstOrFail();

        return $invoice->load(['payments' => fn ($query) => $query->withoutGlobalScope('school'), 'exemption', 'installments', 'lines']);
    }

    /**
     * Reconcile records affected by a payment or exemption mutation.
     *
     * @param  array<int, string|null>  $invoiceIds
     */
    public static function syncStatuses(array $invoiceIds): void
    {
        $ids = array_values(array_unique(array_filter($invoiceIds)));
        sort($ids);

        DB::transaction(function () use ($ids): void {
            /** PostgreSQL FK checks take key-share locks while child rows are written. */
            $lock = DB::getDriverName() === 'pgsql' ? 'for no key update' : true;
            $invoices = static::withoutGlobalScope('school')->whereKey($ids)->orderBy('id')->lock($lock)->get();
            $invoices->load(['payments' => fn ($query) => $query->withoutGlobalScope('school'), 'exemption', 'installments', 'lines']);

            foreach ($invoices as $invoice) {
                $invoice->persistLedgerSummary();
            }
        });
    }

    /**
     * Bring the stored status in line with the payments and today's date.
     */
    public function syncStatus(): static
    {
        $relations = $this->getQueueableRelations();
        static::syncStatuses([$this->id]);

        return $this->refresh()->load([...$relations, 'payments', 'exemption', 'installments', 'lines']);
    }

    protected function persistLedgerSummary(): void
    {
        $ledger = $this->ledgerMinor();

        $this->forceFill($this->ledgerSummary($ledger))->saveQuietly();

        foreach ($ledger['installments'] as $part) {
            $this->installments()->where('seq', $part['seq'])->update(['net_due_minor' => $part['amount']]);
        }
    }

    /**
     * The columns that keep a settled ledger on the invoice.
     *
     * @param  array{balance: int, overdue: int, paid: int, due: int, ...}  $ledger
     * @return array{status: InvoiceStatus, due_minor: int, paid_minor: int, balance_minor: int, overdue_minor: int, ledger_updated_on: string}
     */
    protected function ledgerSummary(array $ledger): array
    {
        return [
            'status' => match (true) {
                $ledger['balance'] <= 0 => InvoiceStatus::Paid,
                $ledger['overdue'] > 0 => InvoiceStatus::Overdue,
                $ledger['paid'] > 0 => InvoiceStatus::Partial,
                default => InvoiceStatus::Pending,
            },
            'due_minor' => $ledger['due'],
            'paid_minor' => $ledger['paid'],
            'balance_minor' => $ledger['balance'],
            'overdue_minor' => $ledger['overdue'],
            'ledger_updated_on' => today()->toDateString(),
        ];
    }

    /**
     * "1st", "2nd"; in French "1er" or "1re", then "2e".
     */
    public static function ordinal(int $number, bool $feminine = false): string
    {
        if (app()->getLocale() === 'fr') {
            return $number === 1 ? ($feminine ? '1re' : '1er') : "{$number}e";
        }

        $suffix = match (true) {
            $number % 100 >= 11 && $number % 100 <= 13 => 'th',
            $number % 10 === 1 => 'st',
            $number % 10 === 2 => 'nd',
            $number % 10 === 3 => 'rd',
            default => 'th',
        };

        return "{$number}{$suffix}";
    }

    /**
     * Total received across all payments.
     */
    public function paidTotal(): float
    {
        return Money::number(Money::sum($this->payments()->pluck('amount')));
    }

    /**
     * Remaining balance. Never stored, always derived.
     */
    public function outstanding(): float
    {
        return Money::number($this->ledgerMinor()['balance']);
    }

    protected function oldestUnpaidInstallmentId(): ?string
    {
        $next = collect($this->ledgerMinor()['installments'])->first(fn (array $part) => $part['state'] !== 'paid');

        return $next ? $this->installments->firstWhere('seq', $next['seq'])?->id : null;
    }
}
