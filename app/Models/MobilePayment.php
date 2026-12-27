<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Models\Concerns\BelongsToSchool;
use BlessDarah\PhpCampay\Campay;
use BlessDarah\PhpCampay\Exceptions\CampayException;
use GuzzleHttp\Exception\BadResponseException;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * A parent's request to pay school fees by mobile money, from when
 * Campus still took it. None can be opened any more; one still open is
 * followed until the operator answers, so money it took is not lost.
 *
 * @property string $id
 * @property string $school_id
 * @property string $student_id
 * @property string $invoice_id
 * @property string $amount
 * @property string $phone
 * @property string|null $operator
 * @property string|null $reference
 * @property string $status
 * @property string|null $failure_reason
 * @property string|null $payment_id
 * @property string|null $overpaid_amount
 * @property Carbon|null $checked_at
 * @property Carbon|null $settled_at
 * @property Carbon $created_at
 */
class MobilePayment extends Model
{
    use BelongsToSchool, HasUuids;

    public const string PENDING = 'pending';

    public const string SUCCESSFUL = 'successful';

    public const string FAILED = 'failed';

    /**
     * No answer came before GIVE_UP_MINUTES. Not final: the parent may
     * still have approved late, so the request keeps being checked for
     * CONFIRM_HOURS and settles if Campay then reports it successful.
     */
    public const string TIMED_OUT = 'timed_out';

    /**
     * The states a request can still leave.
     *
     * @var list<string>
     */
    public const array OPEN = [self::PENDING, self::TIMED_OUT];

    /**
     * A request with no answer after this long is marked timed out.
     */
    public const int GIVE_UP_MINUTES = 10;

    /**
     * A timed-out request is still asked about for this long after it
     * was made, then closed as failed.
     */
    public const int CONFIRM_HOURS = 24;

    /**
     * How often, at most, the scheduled check asks about a timed-out
     * request.
     */
    public const int RECHECK_MINUTES = 5;

    protected $fillable = [
        'school_id',
        'student_id',
        'invoice_id',
        'amount',
        'phone',
        'operator',
        'reference',
        'status',
        'failure_reason',
        'payment_id',
        'overpaid_amount',
        'checked_at',
        'settled_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'checked_at' => 'datetime',
            'settled_at' => 'datetime',
        ];
    }

    /**
     * The nine digits of a Cameroonian number, without +237 or spaces.
     */
    public static function localDigits(string $phone): string
    {
        $digits = (string) preg_replace('/\D/', '', $phone);

        return strlen($digits) > 9 ? substr($digits, -9) : $digits;
    }

    /**
     * Ask Campay how the request stands. A successful one is recorded on
     * the invoice once, however often this runs.
     *
     * @phpstan-impure
     */
    public function refreshStatus(Campay $campay): self
    {
        if (! $this->isOpen()) {
            return $this;
        }

        if ($this->reference === null) {
            return $this->tooOld() ? $this->fail('unreachable') : $this;
        }

        try {
            $answer = static::decode($campay->getTransactionStatus($this->reference));
        } catch (CampayException $exception) {
            Log::warning('Campay status check failed.', ['mobile_payment' => $this->id, 'error' => $exception->getMessage(), 'campay' => static::campaySaid($exception)]);

            return $this->noAnswer();
        }

        return match (strtoupper((string) ($answer['status'] ?? ''))) {
            'SUCCESSFUL' => $this->settle($answer),
            'FAILED' => $this->fail(static::reasonFrom($answer)),
            default => $this->noAnswer(),
        };
    }

    /**
     * Whether the request can still settle or fail.
     */
    public function isOpen(): bool
    {
        return in_array($this->status, static::OPEN, true);
    }

    public function tooOld(): bool
    {
        return $this->created_at->lt(now()->subMinutes(static::GIVE_UP_MINUTES));
    }

    /**
     * Whether a request has gone unanswered for so long that it is
     * closed for good.
     */
    public function pastConfirmation(): bool
    {
        return $this->created_at->lt(now()->subHours(static::CONFIRM_HOURS));
    }

    /**
     * Campay had nothing final to say: keep waiting, mark the request
     * timed out once the prompt has surely expired, and close it only
     * after CONFIRM_HOURS.
     */
    protected function noAnswer(): self
    {
        return match (true) {
            $this->pastConfirmation() => $this->fail('timeout'),
            $this->tooOld() && $this->status === static::PENDING => $this->moveTo(static::TIMED_OUT, 'timeout'),
            default => tap($this)->update(['checked_at' => now()]),
        };
    }

    /**
     * Record money Campay collected. It is always recorded, even late or
     * when the invoice was settled meanwhile; the balance is read under
     * the invoice lock, and any part above it is kept as overpaid and
     * audited so the bursar can refund it.
     *
     * @param  array<string, mixed>  $answer
     */
    protected function settle(array $answer): self
    {
        DB::transaction(function () use ($answer) {
            $fresh = static::whereKey($this->id)->lockForUpdate()->firstOrFail();

            if ($fresh->payment_id !== null || ! $fresh->isOpen()) {
                return;
            }

            $requested = Money::units($fresh->amount);
            $collected = static::collectedFrom($answer) ?? $requested;

            if ($collected <= 0) {
                Log::warning('Campay reported a successful payment with no amount collected.', ['mobile_payment' => $fresh->id, 'campay' => $answer]);

                return;
            }

            $invoice = Invoice::lockForLedger($fresh->invoice_id);
            $overpaid = max(0, $collected - $invoice->ledgerMinor()['school']['balance']);
            $operatorReference = $answer['operator_reference'] ?? null;
            $payment = $invoice->recordPayment(
                Money::decimal($collected),
                PaymentMethod::MobileMoney,
                null,
                null,
                is_string($operatorReference) && $operatorReference !== '' ? $operatorReference : $fresh->reference,
                now(),
            );

            $fresh->update([
                'status' => static::SUCCESSFUL,
                'failure_reason' => null,
                'payment_id' => $payment->id,
                'overpaid_amount' => $overpaid > 0 ? Money::decimal($overpaid) : null,
                'operator' => is_string($answer['operator'] ?? null) ? $answer['operator'] : $fresh->operator,
                'settled_at' => now(),
                'checked_at' => now(),
            ]);

            if ($collected !== $requested) {
                Log::warning('Campay collected a different amount than requested.', ['mobile_payment' => $fresh->id, 'requested' => $fresh->amount, 'collected' => Money::decimal($collected)]);
                AuditEvent::record(School::findOrFail($fresh->school_id), null, 'mobile_payment', $fresh->id, 'amount_differs', [
                    'receipt' => $payment->receipt_no,
                    'requested' => $fresh->amount,
                    'collected' => Money::decimal($collected),
                ]);
            }

            if ($overpaid > 0) {
                AuditEvent::record(School::findOrFail($fresh->school_id), null, 'mobile_payment', $fresh->id, 'overpaid', [
                    'receipt' => $payment->receipt_no,
                    'amount' => Money::decimal($collected),
                    'overpaid' => Money::decimal($overpaid),
                ]);
            }
        });

        return $this->refresh();
    }

    /**
     * The amount Campay says it collected, in minor units, or null when
     * its answer does not say.
     *
     * @param  array<string, mixed>  $answer
     */
    protected static function collectedFrom(array $answer): ?int
    {
        $amount = $answer['amount'] ?? null;

        return is_int($amount) || is_float($amount) || (is_string($amount) && is_numeric($amount))
            ? Money::units((string) $amount)
            : null;
    }

    protected function fail(string $reason): self
    {
        return $this->moveTo(static::FAILED, $reason);
    }

    /**
     * Move a request that is still open to another state, under a lock,
     * so a poller that lost the race never overwrites a request another
     * one has already settled or closed.
     */
    protected function moveTo(string $status, string $reason): self
    {
        DB::transaction(function () use ($status, $reason): void {
            $fresh = static::whereKey($this->id)->lockForUpdate()->first();

            if ($fresh !== null && $fresh->isOpen()) {
                $fresh->update(['status' => $status, 'failure_reason' => $reason, 'checked_at' => now()]);
            }
        });

        return $this->refresh();
    }

    /**
     * What Campay answered when it refused a request, for the log.
     */
    protected static function campaySaid(CampayException $exception): ?string
    {
        $previous = $exception->getPrevious();

        return $previous instanceof BadResponseException
            ? mb_substr((string) $previous->getResponse()->getBody(), 0, 1000)
            : null;
    }

    /**
     * @param  array<string, mixed>  $answer
     */
    protected static function reasonFrom(array $answer): string
    {
        $said = strtolower((string) ($answer['reason'] ?? $answer['message'] ?? ''));

        return match (true) {
            str_contains($said, 'insufficient') || str_contains($said, 'balance') => 'insufficient',
            str_contains($said, 'timeout') || str_contains($said, 'expired') => 'timeout',
            default => 'declined',
        };
    }

    /**
     * @return array<string, mixed>
     */
    protected static function decode(string $body): array
    {
        $data = json_decode($body, true);

        return is_array($data) ? $data : [];
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
