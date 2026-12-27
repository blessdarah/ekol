<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A receipt from the ministry's portal, as the bursar copied it. It
 * takes nothing off the bill until the bursar has found the payment on
 * the portal; then it becomes a payment on the fees paid to the ministry.
 *
 * @property string $id
 * @property string $school_id
 * @property string $student_id
 * @property string $invoice_id
 * @property string $reference
 * @property string|null $reference_key
 * @property string $national_matricule
 * @property string $amount
 * @property Carbon $paid_on
 * @property string|null $scan_path
 * @property string $status
 * @property string|null $refusal_reason
 * @property string|null $payment_id
 * @property string|null $extra_amount
 * @property string|null $recorded_by
 * @property string|null $checked_by
 * @property Carbon|null $checked_at
 * @property Carbon $created_at
 */
class MinistryReceipt extends Model
{
    use BelongsToSchool, HasUuids;

    public const string TO_CHECK = 'to_check';

    public const string CONFIRMED = 'confirmed';

    public const string REFUSED = 'refused';

    /**
     * Where anyone can look a payment up by matricule or payment ID.
     */
    public const string PORTAL_URL = 'https://cartescolaire.cm/verify-payment';

    /**
     * Where parents find out how to pay.
     */
    public const string PAY_URL = 'https://cartescolaire.cm/pay-fees';

    protected $fillable = [
        'school_id',
        'student_id',
        'invoice_id',
        'reference',
        'reference_key',
        'national_matricule',
        'amount',
        'paid_on',
        'scan_path',
        'status',
        'refusal_reason',
        'payment_id',
        'extra_amount',
        'recorded_by',
        'checked_by',
        'checked_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'paid_on' => 'date',
            'checked_at' => 'datetime',
        ];
    }

    /**
     * A payment ID or matricule as it is compared: capitals and digits
     * only, however it was typed.
     */
    public static function keyFor(string $typed): string
    {
        return (string) preg_replace('/[^A-Z0-9]/', '', mb_strtoupper($typed));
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

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }
}
