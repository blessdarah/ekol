<?php

namespace App\Models;

use App\Enums\PayBasis;
use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What a school-paid teacher earns from a month on, until a later
 * salary starts. The earlier ones are kept as the history.
 *
 * @property string $id
 * @property string $school_id
 * @property string $staff_id
 * @property PayBasis $basis
 * @property string $amount for the month, or for one period
 * @property string $starts_month as "2026-12"
 * @property string|null $set_by
 */
class StaffSalary extends Model
{
    use BelongsToSchool, HasUuids;

    protected $fillable = [
        'school_id',
        'staff_id',
        'basis',
        'amount',
        'starts_month',
        'set_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'basis' => PayBasis::class,
            'amount' => 'decimal:2',
        ];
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
    public function setter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'set_by');
    }
}
