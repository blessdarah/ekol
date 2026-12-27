<?php

namespace App\Http;

use App\Models\Announcement;
use App\Models\School;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Announcements as the pages show them, with times on the school's clock.
 */
class AnnouncementPresentation
{
    /**
     * The people an announcement goes to: every teacher of the school.
     *
     * @return Builder<User>
     */
    public static function teachers(School $school): Builder
    {
        return User::where('school_id', $school->id)->teaching();
    }

    public static function moment(School $school, ?CarbonInterface $at): ?string
    {
        return $at?->copy()->setTimezone($school->timezone)->translatedFormat('j M Y, H:i');
    }

    /**
     * One announcement as a teacher reads it.
     *
     * @return array{id: string, kind: string, title: string, body: string, published: string|null, edited: string|null, author: string|null, unread: bool}
     */
    public static function forReader(School $school, Announcement $announcement, bool $unread): array
    {
        return [
            'id' => $announcement->id,
            'kind' => $announcement->kind->value,
            ...$announcement->textFor(app()->getLocale()),
            'published' => self::moment($school, $announcement->publish_at),
            'edited' => self::moment($school, $announcement->edited_at),
            'author' => $announcement->author?->full_name,
            'unread' => $unread,
        ];
    }
}
