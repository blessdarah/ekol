<?php

namespace App\Http\Controllers;

use App\Actions\Announcements\DeleteAnnouncement;
use App\Actions\Announcements\RescheduleAnnouncement;
use App\Actions\Announcements\SaveAnnouncement;
use App\Enums\AnnouncementStatus;
use App\Http\AnnouncementPresentation;
use App\Http\Requests\Announcements\SaveAnnouncementRequest;
use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\AuditEvent;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * What the school tells its teachers: writing it, publishing it, and
 * seeing who opened it.
 */
class AnnouncementController extends Controller
{
    protected const int PER_PAGE = 25;

    public function index(Request $request): Response
    {
        $school = $this->schoolContext->school();
        $status = AnnouncementStatus::tryFrom((string) $request->query('status', ''));
        $teachers = AnnouncementPresentation::teachers($school)->count();

        $announcements = Announcement::query()
            ->when($status, fn (Builder $query, AnnouncementStatus $status) => $query->withStatus($status))
            ->withCount(['reads as opened_count' => $this->byTeachers(...)])
            ->orderByRaw('COALESCE(publish_at, updated_at) DESC')
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return Inertia::render('announcements/index', [
            'status' => $status?->value,
            'teachers' => $teachers,
            'counts' => [
                'draft' => Announcement::withStatus(AnnouncementStatus::Draft)->count(),
                'scheduled' => Announcement::withStatus(AnnouncementStatus::Scheduled)->count(),
                'published' => Announcement::withStatus(AnnouncementStatus::Published)->count(),
            ],
            'term' => $this->termFigures($teachers),
            'announcements' => [
                'data' => array_map(fn (Announcement $announcement) => [
                    'id' => $announcement->id,
                    'kind' => $announcement->kind->value,
                    'title' => $announcement->title,
                    'french' => $announcement->title_fr !== null && $announcement->body_fr !== null,
                    'status' => $announcement->status()->value,
                    'when' => AnnouncementPresentation::moment($school, $announcement->publish_at ?? $announcement->updated_at),
                    'opened' => (int) $announcement->getAttribute('opened_count'),
                ], $announcements->items()),
                'page' => $announcements->currentPage(),
                'lastPage' => $announcements->lastPage(),
            ],
        ]);
    }

    public function create(): Response
    {
        return $this->form($this->schoolContext->school(), null);
    }

    public function store(SaveAnnouncementRequest $request, SaveAnnouncement $save): RedirectResponse
    {
        return $this->save($request, $save, null);
    }

    public function show(string $announcement): Response|RedirectResponse
    {
        $school = $this->schoolContext->school();
        $target = Announcement::with('author:id,full_name')->findOrFail($announcement);

        if ($target->status() === AnnouncementStatus::Draft) {
            return to_route('announcements.edit', $target->id);
        }

        $opened = $target->reads()->pluck('read_at', 'user_id');

        return Inertia::render('announcements/show', [
            'announcement' => [
                'id' => $target->id,
                ...$target->only(['title', 'body', 'title_fr', 'body_fr']),
                'kind' => $target->kind->value,
                'status' => $target->status()->value,
                'when' => AnnouncementPresentation::moment($school, $target->publish_at),
                'edited' => AnnouncementPresentation::moment($school, $target->edited_at),
                'author' => $target->author?->full_name,
            ],
            'teachers' => AnnouncementPresentation::teachers($school)
                ->orderByRaw('COALESCE(family_name, full_name)')
                ->orderBy('full_name')
                ->get()
                ->map(fn (User $teacher) => [
                    'id' => $teacher->id,
                    'name' => $teacher->full_name,
                    'opened' => AnnouncementPresentation::moment($school, $opened->get($teacher->id)),
                    'has_account' => $teacher->hasPortalAccount(),
                ]),
            'history' => AuditEvent::where('entity', 'announcement')
                ->where('entity_id', $target->id)
                ->with('actor:id,full_name')
                ->latest('occurred_at')
                ->get()
                ->map(fn (AuditEvent $event) => [
                    'id' => $event->id,
                    'action' => $event->action,
                    'by' => $event->actor?->full_name,
                    'on' => AnnouncementPresentation::moment($school, $event->occurred_at),
                ]),
        ]);
    }

    public function edit(string $announcement): Response
    {
        return $this->form($this->schoolContext->school(), Announcement::findOrFail($announcement));
    }

    public function update(SaveAnnouncementRequest $request, SaveAnnouncement $save, string $announcement): RedirectResponse
    {
        return $this->save($request, $save, Announcement::findOrFail($announcement));
    }

    public function publish(Request $request, RescheduleAnnouncement $reschedule, string $announcement): RedirectResponse
    {
        $target = Announcement::findOrFail($announcement);
        $reschedule->handle($this->schoolContext->school(), $target, $request->user(), AnnouncementStatus::Published)
            ? $this->notify('Announcement published. Teachers can see it now.')
            : $this->notify('This announcement is no longer scheduled.', 'error');

        return to_route('announcements.show', $target->id);
    }

    public function unschedule(Request $request, RescheduleAnnouncement $reschedule, string $announcement): RedirectResponse
    {
        $target = Announcement::findOrFail($announcement);
        $reschedule->handle($this->schoolContext->school(), $target, $request->user(), AnnouncementStatus::Draft)
            ? $this->notify('Announcement moved back to drafts.')
            : $this->notify('This announcement is no longer scheduled.', 'error');

        return to_route('announcements.show', $target->id);
    }

    public function destroy(Request $request, DeleteAnnouncement $delete, string $announcement): RedirectResponse
    {
        $delete->handle($this->schoolContext->school(), Announcement::findOrFail($announcement), $request->user());

        $this->notify('Announcement deleted.');

        return to_route('announcements');
    }

    protected function form(School $school, ?Announcement $announcement): Response
    {
        $now = now($school->timezone);
        $planned = $announcement?->publish_at?->setTimezone($school->timezone);

        return Inertia::render('announcements/form', [
            'teachers' => AnnouncementPresentation::teachers($school)->count(),
            'today' => $now->toDateString(),
            'announcement' => $announcement ? [
                'id' => $announcement->id,
                ...$announcement->only(['title', 'body', 'title_fr', 'body_fr']),
                'kind' => $announcement->kind->value,
                'status' => $announcement->status()->value,
                'publish_on' => $planned?->toDateString(),
                'publish_time' => $planned?->format('H:i'),
            ] : null,
        ]);
    }

    protected function save(SaveAnnouncementRequest $request, SaveAnnouncement $save, ?Announcement $announcement): RedirectResponse
    {
        /** @var array{kind: string, title: string, body?: string|null, title_fr?: string|null, body_fr?: string|null} $text */
        $text = $request->safe()->only(['kind', 'title', 'body', 'title_fr', 'body_fr']);
        $wasPublished = $announcement?->isPublished() ?? false;
        $saved = $save->handle($this->schoolContext->school(), $announcement, $request->user(), $text, $request->publishAt());

        $this->notify(match (true) {
            $wasPublished => 'Changes saved. Teachers see the new text.',
            $saved->status() === AnnouncementStatus::Draft => 'Draft saved.',
            $saved->status() === AnnouncementStatus::Scheduled => 'Announcement scheduled.',
            default => 'Announcement published. Teachers can see it now.',
        });

        return $saved->status() === AnnouncementStatus::Draft
            ? to_route('announcements')
            : to_route('announcements.show', $saved->id);
    }

    /**
     * How much was published this term, and how much of it was opened.
     *
     * @return array{published: int, opened_percent: int|null}|null
     */
    protected function termFigures(int $teachers): ?array
    {
        $term = $this->schoolContext->term();

        if (! $term) {
            return null;
        }

        $published = Announcement::withStatus(AnnouncementStatus::Published)
            ->where('publish_at', '>=', $term->starts_on)
            ->withCount(['reads as opened_count' => $this->byTeachers(...)])
            ->get(['id']);
        $possible = $published->count() * $teachers;

        return [
            'published' => $published->count(),
            'opened_percent' => $possible > 0 ? (int) round($published->sum('opened_count') * 100 / $possible) : null,
        ];
    }

    /**
     * Only people who still teach are counted, so the figure never
     * passes the number of teachers it is set against.
     *
     * @param  Builder<AnnouncementRead>  $reads
     */
    protected function byTeachers(Builder $reads): void
    {
        $reads->whereHas('reader', fn (Builder $reader) => $reader->teaching());
    }
}
