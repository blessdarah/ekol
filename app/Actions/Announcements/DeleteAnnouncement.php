<?php

namespace App\Actions\Announcements;

use App\Models\Announcement;
use App\Models\AuditEvent;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Remove an announcement for good, with the record of who opened it.
 * What it said stays in the audit trail.
 */
class DeleteAnnouncement
{
    public function handle(School $school, Announcement $announcement, ?User $actor): void
    {
        if ($announcement->school_id !== $school->id) {
            throw new InvalidArgumentException('The announcement must belong to the school.');
        }

        DB::transaction(function () use ($school, $announcement, $actor) {
            $announcement->delete();

            AuditEvent::record($school, $actor, 'announcement', $announcement->id, 'deleted', [
                ...$announcement->only(['title', 'body', 'title_fr', 'body_fr']),
                'kind' => $announcement->kind->value,
                'publish_at' => $announcement->publish_at?->toIso8601String(),
            ]);
        });
    }
}
