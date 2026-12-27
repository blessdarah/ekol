<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Money given to a school-paid teacher for one month. A payment
 * recorded by mistake is cancelled, never changed or deleted.
 *
 * @property string $id
 * @property string $school_id
 * @property string $staff_id
 * @property string $month as "2026-12"
 * @property string $amount
 * @property PaymentMethod $method
 * @property string|null $reference
 * @property Carbon $paid_on
 * @property string|null $recorded_by
 * @property Carbon|null $cancelled_at
 * @property string|null $cancelled_by
 */
class StaffPayment extends Model
{
    use BelongsToSchool, HasUuids;

    protected $fillable = [
        'school_id',
        'staff_id',
        'month',
        'amount',
        'method',
        'reference',
        'paid_on',
        'recorded_by',
        'cancelled_at',
        'cancelled_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'method' => PaymentMethod::class,
            'paid_on' => 'date',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * Payments that still count.
     *
     * @param  Builder<StaffPayment>  $query
     */
    public function scopeStanding(Builder $query): void
    {
        $query->whereNull('cancelled_at');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
