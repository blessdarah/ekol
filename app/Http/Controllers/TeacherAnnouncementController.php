<?php

namespace App\Http\Controllers;

use App\Enums\AnnouncementStatus;
use App\Http\AnnouncementPresentation;
use App\Models\Announcement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A teacher's side of announcements: what the school published, newest
 * first. Opening one marks it as read.
 */
class TeacherAnnouncementController extends Controller
{
    protected const int PER_PAGE = 20;

    public function index(Request $request): Response
    {
        $school = $this->schoolContext->school();
        $teacher = $request->user();

        $announcements = Announcement::withStatus(AnnouncementStatus::Published)
            ->with('author:id,full_name')
            ->withExists(['reads as opened' => fn (Builder $reads) => $reads->where('user_id', $teacher->id)])
            ->latest('publish_at')
            ->orderBy('id')
            ->paginate(self::PER_PAGE);

        return Inertia::render('teacher/announcements', [
            'announcements' => array_map(
                fn (Announcement $announcement) => AnnouncementPresentation::forReader($school, $announcement, ! $announcement->getAttribute('opened')),
                $announcements->items(),
            ),
            'page' => $announcements->currentPage(),
            'lastPage' => $announcements->lastPage(),
        ]);
    }

    public function show(Request $request, string $announcement): Response
    {
        $target = Announcement::withStatus(AnnouncementStatus::Published)
            ->with('author:id,full_name')
            ->findOrFail($announcement);
        $target->markReadBy($request->user());

        return Inertia::render('teacher/announcement', [
            'announcement' => AnnouncementPresentation::forReader($this->schoolContext->school(), $target, false),
        ]);
    }
}
