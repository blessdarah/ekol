<?php

namespace App\Actions\Announcements;

use App\Models\Announcement;
use App\Models\AuditEvent;
use App\Models\School;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Write an announcement or change it, and settle when teachers see it.
 * Once published it stays published: only its text can still change.
 */
class SaveAnnouncement
{
    /**
     * @param  array{kind: string, title: string, body?: string|null, title_fr?: string|null, body_fr?: string|null}  $text
     * @param  CarbonInterface|null  $publishAt  null keeps it as a draft
     */
    public function handle(School $school, ?Announcement $announcement, ?User $actor, array $text, ?CarbonInterface $publishAt): Announcement
    {
        if ($announcement && $announcement->school_id !== $school->id) {
            throw new InvalidArgumentException('The announcement must belong to the school.');
        }

        return DB::transaction(function () use ($school, $announcement, $actor, $text, $publishAt) {
            $target = $announcement
                ? Announcement::whereKey($announcement->id)->lockForUpdate()->firstOrFail()
                : new Announcement(['school_id' => $school->id, 'author_id' => $actor?->id]);
            $wasPublished = $target->isPublished();

            // Its time may have come while the form was open.
            if ($wasPublished && ($publishAt === null || $publishAt->isFuture())) {
                throw ValidationException::withMessages([
                    'intent' => __('Teachers can already see this announcement. Open it again to change its text.'),
                ]);
            }

            $target->fill($text);
            $changed = $target->isDirty();

            if ($wasPublished) {
                if (! $changed) {
                    return $target;
                }

                $target->edited_at = now();
            } else {
                $target->publish_at = $publishAt;
            }

            $action = match (true) {
                $wasPublished => 'edited',
                $publishAt === null => 'drafted',
                $publishAt->isFuture() => 'scheduled',
                default => 'published',
            };
            $target->save();

            AuditEvent::record($school, $actor, 'announcement', $target->id, $action, [
                'title' => $target->title,
                'kind' => $target->kind->value,
                'publish_at' => $target->publish_at?->toIso8601String(),
            ]);

            return $target;
        });
    }
}
