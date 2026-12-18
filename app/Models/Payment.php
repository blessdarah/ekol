<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Append-only receipt. A null installment_id is a lump-sum top-up
 * against the whole invoice. Rows are never updated.
 *
 * @property string $id
 * @property string|null $school_id
 * @property string $invoice_id
 * @property string|null $installment_id
 * @property string $amount
 * @property PaymentMethod $method
 * @property string|null $reference
 * @property Carbon $received_at
 * @property string|null $received_by
 * @property string|null $receipt_no
 */
class Payment extends Model
{
    use BelongsToSchool, HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'school_id',
        'invoice_id',
        'installment_id',
        'amount',
        'method',
        'reference',
        'received_at',
        'received_by',
        'receipt_no',
    ];

    /**
     * A payment belongs to its invoice's school, wherever it is taken.
     */
    protected static function booted(): void
    {
        static::saving(function (Payment $payment): void {
            if ($payment->isDirty('invoice_id') || $payment->school_id === null) {
                $payment->school_id = Invoice::withoutGlobalScope('school')->whereKey($payment->invoice_id)->value('school_id');
            }
        });

        static::saved(function (Payment $record): void {
            Invoice::syncStatuses([$record->invoice_id, (string) $record->getRawOriginal('invoice_id')]);
        });

        static::deleted(function (Payment $record): void {
            Invoice::syncStatuses([$record->invoice_id]);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'method' => PaymentMethod::class,
            'received_at' => 'datetime',
        ];
    }

    /**
     * The next receipt number for a school and year, like RC-25-0388.
     *
     * Numbers come from one counter row per school and year, locked for
     * the rest of the caller's transaction, so two payments taken at the
     * same moment queue for it instead of both reading the same last
     * number. The row is started from the highest receipt the school
     * already issued that year, so numbering carries on where it was.
     */
    public static function nextReceipt(string $schoolId, \DateTimeInterface $receivedAt): string
    {
        $year = $receivedAt->format('y');
        $prefix = 'RC-'.$year.'-';

        return DB::transaction(function () use ($schoolId, $year, $prefix): string {
            $counter = fn () => DB::table('receipt_counters')->where('school_id', $schoolId)->where('year', $year);

            if (! $counter()->exists()) {
                DB::table('receipt_counters')->insertOrIgnore([
                    'school_id' => $schoolId,
                    'year' => $year,
                    'last_number' => static::highestReceiptNumber($schoolId, $prefix),
                ]);
            }

            $next = ((int) $counter()->lockForUpdate()->value('last_number')) + 1;
            $counter()->update(['last_number' => $next]);

            return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        });
    }

    /**
     * The highest number among a school's receipts with this prefix.
     */
    protected static function highestReceiptNumber(string $schoolId, string $prefix): int
    {
        return (int) static::withoutGlobalScope('school')
            ->where('school_id', $schoolId)
            ->where('receipt_no', 'like', $prefix.'%')
            ->pluck('receipt_no')
            ->map(fn (?string $number) => (int) substr((string) $number, strlen($prefix)))
            ->max();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    /**
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * @return BelongsTo<Installment, $this>
     */
    public function installment(): BelongsTo
    {
        return $this->belongsTo(Installment::class);
    }
}
