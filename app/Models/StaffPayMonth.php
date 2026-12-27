<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The periods the school counted for a teacher in a month, when the
 * teacher is paid by the period.
 *
 * @property string $id
 * @property string $school_id
 * @property string $staff_id
 * @property string $month as "2026-12"
 * @property int $periods
 */
class StaffPayMonth extends Model
{
    use BelongsToSchool, HasUuids;

    protected $fillable = [
        'school_id',
        'staff_id',
        'month',
        'periods',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'periods' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }
}
