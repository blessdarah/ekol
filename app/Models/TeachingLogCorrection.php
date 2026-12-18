<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A dated note added to a submitted log. The log itself is never
 * rewritten; what changed is said here.
 *
 * @property string $id
 * @property string $teaching_log_id
 * @property string|null $user_id
 * @property string $note
 * @property Carbon $created_at
 */
class TeachingLogCorrection extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $fillable = [
        'teaching_log_id',
        'user_id',
        'note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
