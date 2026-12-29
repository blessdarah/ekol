<?php

namespace App\Http\Middleware;

use App\Enums\InvoiceStatus;
use App\Enums\UserRole;
use App\Http\SchoolContext;
use App\Models\Announcement;
use App\Models\Invoice;
use App\Models\School;
use App\Models\TeachingLog;
use App\Models\Term;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'platformVisit' => fn () => app()->bound('currentPlatformVisit') ? [
                'school' => app('currentSchool')->name,
                'started' => app('currentPlatformVisit')->started_at->toIso8601String(),
                'expires' => app('currentPlatformVisit')->expires_at->toIso8601String(),
            ] : null,
            'demoSchool' => fn () => ($school = $this->currentSchool())?->is_demo ? [
                'expires' => $school->demo_expires_at?->toDateString(),
            ] : null,
            'auth' => [
                'user' => $request->user()?->only(['id', 'full_name', 'email']),
            ],
            'can' => fn () => $this->sharedAbilities($request),
            'locale' => fn () => app()->getLocale(),
            'locales' => School::LOCALES,
            'school' => fn () => $this->sharedSchool($request),
            'term' => fn () => $this->sharedTerm($request),
            'shellUser' => fn () => $this->sharedShellUser($request),
            'feeBadge' => fn () => $this->sharedFeeBadge($request),
            'logBadge' => fn () => $this->sharedLogBadge($request),
            'announcementBadge' => fn () => $this->sharedAnnouncementBadge($request),
        ];
    }

    /**
     * What the signed-in person may do, ability by ability, so pages read
     * permissions instead of working them out again.
     *
     * @return array<string, bool>
     */
    protected function sharedAbilities(Request $request): array
    {
        $user = $request->user();

        return collect(UserRole::ABILITIES)
            ->mapWithKeys(fn (string $ability) => [$ability => $user !== null && $user->can($ability)])
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function sharedSchool(Request $request): ?array
    {
        $school = $this->currentSchool();

        if (! $school) {
            return null;
        }

        return [
            'id' => $school->id,
            'name' => $school->name,
            'code' => $school->code,
            'slug' => $school->slug,
            'logo_url' => $school->logoUrl(),
            'sections' => $school->sections,
            'role' => $request->user()?->role->value,
        ];
    }

    /**
     * The school's current term, looked up once per request.
     */
    protected function currentTerm(School $school): ?Term
    {
        $context = app(SchoolContext::class);

        return $context->hasSchool() && $context->school()->is($school)
            ? $context->term()
            : $school->terms()->current()->first();
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function sharedTerm(Request $request): ?array
    {
        $school = $this->currentSchool();

        if (! $school) {
            return null;
        }

        $term = $this->currentTerm($school);

        if (! $term) {
            return null;
        }

        // Signed in Carbon 3: past dates come back negative.
        $days = abs((int) today()->diffInDays($term->starts_on));
        $week = (int) floor($days / 7) + 1;
        $week = max(1, min($week, $term->week_count));

        return [
            'label' => $term->label,
            'weekLabel' => __('Week :week of :weeks', ['week' => $week, 'weeks' => $term->week_count]),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function sharedShellUser(Request $request): ?array
    {
        $user = $request->user();

        if (! $user) {
            return null;
        }

        return [
            'full_name' => $user->full_name,
            'email' => $user->is_platform_admin ? null : $user->email,
            'schools' => $user->schoolsOf(),
            'roleLabel' => $user->is_platform_admin ? __('ekøl super-admin') : $user->role->label(),
            'portal' => $user->role->teaches() ? 'teacher' : 'admin',
        ];
    }

    protected function sharedFeeBadge(Request $request): ?int
    {
        $school = $this->currentSchool();

        if (! $school || ! $request->user()?->can('manage-fees')) {
            return null;
        }

        $count = Invoice::where('status', InvoiceStatus::Overdue)
            ->whereHas('student', fn ($query) => $query->where('school_id', $school->id))
            ->count();

        return $count > 0 ? $count : null;
    }

    /**
     * Lessons a teacher has taught and can still log but has not, for
     * the Teaching Log link.
     */
    protected function sharedLogBadge(Request $request): ?int
    {
        $user = $request->user();
        $school = $this->currentSchool();

        if (! $user instanceof User || ! $school || $user->is_platform_admin || ! $user->role->teaches()) {
            return null;
        }

        $term = $this->currentTerm($school);
        $count = count(TeachingLog::waitingFor($user, $school, $term, now($school->timezone)));

        return $count > 0 ? $count : null;
    }

    /**
     * Announcements a teacher has not opened yet.
     */
    protected function sharedAnnouncementBadge(Request $request): ?int
    {
        $user = $request->user();

        if (! $user instanceof User || ! $this->currentSchool() || ! $user->can('read-announcements')) {
            return null;
        }

        $count = Announcement::forSchool((string) $user->school_id)->unreadBy($user)->count();

        return $count > 0 ? $count : null;
    }

    /**
     * The school whose address this is. The main address belongs to none,
     * whichever school the browser visited before.
     */
    protected function currentSchool(): ?School
    {
        return app()->bound('currentSchool') && app('currentSchool') instanceof School ? app('currentSchool') : null;
    }
}
