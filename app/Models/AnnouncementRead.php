<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The first time a teacher opened an announcement.
 *
 * @property string $id
 * @property string $school_id
 * @property string $announcement_id
 * @property string $user_id
 * @property Carbon $read_at
 */
class AnnouncementRead extends Model
{
    use BelongsToSchool, HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'school_id',
        'announcement_id',
        'user_id',
        'read_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Announcement, $this>
     */
    public function announcement(): BelongsTo
    {
        return $this->belongsTo(Announcement::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
