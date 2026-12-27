<?php

namespace App\Actions\Announcements;

use App\Enums\AnnouncementStatus;
use App\Models\Announcement;
use App\Models\AuditEvent;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Decide again about an announcement that is waiting for its time:
 * publish it straight away, or put it back among the drafts.
 */
class RescheduleAnnouncement
{
    /**
     * @return bool false when it was no longer waiting, and nothing changed
     */
    public function handle(School $school, Announcement $announcement, ?User $actor, AnnouncementStatus $to): bool
    {
        if ($announcement->school_id !== $school->id) {
            throw new InvalidArgumentException('The announcement must belong to the school.');
        }

        if ($to === AnnouncementStatus::Scheduled) {
            throw new InvalidArgumentException('A new time is set by saving the announcement.');
        }

        return DB::transaction(function () use ($school, $announcement, $actor, $to) {
            $target = Announcement::whereKey($announcement->id)->lockForUpdate()->firstOrFail();

            if ($target->status() !== AnnouncementStatus::Scheduled) {
                return false;
            }

            $publishing = $to === AnnouncementStatus::Published;
            $target->update(['publish_at' => $publishing ? now() : null]);

            AuditEvent::record($school, $actor, 'announcement', $target->id, $publishing ? 'published' : 'unscheduled', [
                'title' => $target->title,
                'kind' => $target->kind->value,
                'publish_at' => $target->publish_at?->toIso8601String(),
            ]);

            return true;
        });
    }
}
