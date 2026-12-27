<?php

namespace App\Models;

use App\Enums\AnnouncementKind;
use App\Enums\AnnouncementStatus;
use App\Models\Concerns\BelongsToSchool;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Something the school tells all its teachers. Without a publishing
 * time it is a draft; with one still to come it is scheduled.
 *
 * @property string $id
 * @property string $school_id
 * @property string|null $author_id
 * @property AnnouncementKind $kind
 * @property string $title
 * @property string|null $body
 * @property string|null $title_fr
 * @property string|null $body_fr
 * @property CarbonInterface|null $publish_at
 * @property CarbonInterface|null $edited_at when its text last changed after it was published
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Announcement extends Model
{
    use BelongsToSchool, HasUuids;

    protected $fillable = [
        'school_id',
        'author_id',
        'kind',
        'title',
        'body',
        'title_fr',
        'body_fr',
        'publish_at',
        'edited_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => AnnouncementKind::class,
            'publish_at' => 'datetime',
            'edited_at' => 'datetime',
        ];
    }

    public function status(): AnnouncementStatus
    {
        return match (true) {
            $this->publish_at === null => AnnouncementStatus::Draft,
            $this->publish_at->isFuture() => AnnouncementStatus::Scheduled,
            default => AnnouncementStatus::Published,
        };
    }

    public function isPublished(): bool
    {
        return $this->status() === AnnouncementStatus::Published;
    }

    /**
     * The text a reader gets: French when it was written and she reads
     * in French, English otherwise.
     *
     * @return array{title: string, body: string}
     */
    public function textFor(string $locale): array
    {
        if ($locale === 'fr' && $this->title_fr !== null && $this->body_fr !== null) {
            return ['title' => $this->title_fr, 'body' => $this->body_fr];
        }

        return ['title' => $this->title, 'body' => (string) $this->body];
    }

    /**
     * Note that a teacher opened it. Only the first time counts.
     */
    public function markReadBy(User $reader): void
    {
        AnnouncementRead::query()->createOrFirst(
            ['announcement_id' => $this->id, 'user_id' => $reader->id],
            ['school_id' => $this->school_id, 'read_at' => now()],
        );
    }

    /**
     * @param  Builder<Announcement>  $query
     */
    public function scopeWithStatus(Builder $query, AnnouncementStatus $status): void
    {
        match ($status) {
            AnnouncementStatus::Draft => $query->whereNull('publish_at'),
            AnnouncementStatus::Scheduled => $query->where('publish_at', '>', now()),
            AnnouncementStatus::Published => $query->where('publish_at', '<=', now()),
        };
    }

    /**
     * Published announcements a teacher has not opened yet.
     *
     * @param  Builder<Announcement>  $query
     */
    public function scopeUnreadBy(Builder $query, User $reader): void
    {
        $query->withStatus(AnnouncementStatus::Published)
            ->whereDoesntHave('reads', fn (Builder $reads) => $reads->where('user_id', $reader->id));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * @return HasMany<AnnouncementRead, $this>
     */
    public function reads(): HasMany
    {
        return $this->hasMany(AnnouncementRead::class);
    }
}
