<?php

namespace App\Models;

use App\Enums\SchoolCycle;
use App\Enums\SchoolSection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * @property string $id
 * @property string $name
 * @property string|null $motto
 * @property string $locale
 * @property string $code
 * @property string $slug
 * @property string $ownership
 * @property string|null $region
 * @property string|null $town
 * @property SchoolCycle|null $cycle
 * @property Collection<int, SchoolSection> $sections
 * @property string|null $subsystem
 * @property string $currency
 * @property string $timezone
 * @property string|null $logo_path
 * @property int $school_days
 * @property string $day_starts_at
 * @property int $period_minutes
 * @property string $pass_mark
 * @property bool $is_demo
 * @property Carbon|null $demo_expires_at
 * @property Carbon|null $suspended_at
 */
class School extends Model
{
    use HasUuids, SoftDeletes;

    /**
     * Subdomains that must never become a school slug (infra + app routes).
     *
     * @var list<string>
     */
    public const array RESERVED_SLUGS = [
        'admin', 'api', 'app', 'assets', 'beta', 'blog', 'cdn', 'demo',
        'docs', 'ftp', 'help', 'mail', 'root', 'smtp', 'staging',
        'static', 'status', 'support', 'test', 'www',
    ];

    /**
     * Ownership options shown as segmented selectors on screen 10.
     *
     * @var list<string>
     */
    public const array OWNERSHIP_OPTIONS = ['government', 'mission', 'private'];

    /**
     * Subsystem options shown as segmented selectors on screen 10.
     *
     * @var list<string>
     */
    public const array SUBSYSTEM_OPTIONS = ['anglophone', 'francophone', 'bilingual'];

    /**
     * Region options for the screen 10 Region select.
     *
     * @var list<string>
     */
    public const array REGIONS = [
        'Adamawa', 'Centre', 'East', 'Far North', 'Littoral',
        'North', 'North West', 'South', 'South West', 'West',
    ];

    /**
     * The languages the app can be read in, by locale code.
     */
    public const array LOCALES = ['en' => 'English', 'fr' => 'Français'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sections' => '["secondary"]',
    ];

    protected $fillable = [
        'name',
        'motto',
        'code',
        'slug',
        'ownership',
        'region',
        'town',
        'cycle',
        'sections',
        'subsystem',
        'currency',
        'timezone',
        'logo_path',
        'school_days',
        'day_starts_at',
        'period_minutes',
        'pass_mark',
        'locale',
    ];

    /**
     * Schools whose parents can use parent services: not a demo, whose
     * guardians are made up, and not suspended.
     *
     * @param  Builder<self>  $query
     */
    public function scopeOpenToParents(Builder $query): void
    {
        $query->where('is_demo', false)->whereNull('suspended_at');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_demo' => 'boolean',
            'demo_expires_at' => 'datetime',
            'suspended_at' => 'datetime',
            'cycle' => SchoolCycle::class,
            'sections' => AsEnumCollection::of(SchoolSection::class),
            'period_minutes' => 'integer',
        ];
    }

    /**
     * The workspace slug feeds subdomain resolution and must never
     * change after creation — not even via crafted requests.
     */
    protected static function booted(): void
    {
        static::saving(function (School $school) {
            if ($school->exists && $school->isDirty('slug')) {
                throw ValidationException::withMessages([
                    'slug' => __('The workspace address cannot be changed.'),
                ]);
            }
        });
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasMany<AcademicYear, $this>
     */
    public function academicYears(): HasMany
    {
        return $this->hasMany(AcademicYear::class);
    }

    /**
     * @return HasMany<Term, $this>
     */
    public function terms(): HasMany
    {
        return $this->hasMany(Term::class);
    }

    /**
     * @return HasMany<Student, $this>
     */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    /**
     * The cycles whose levels this school can have.
     *
     * @return list<string>
     */
    public function cycles(): array
    {
        return array_values(array_map(
            fn (SchoolCycle $cycle) => $cycle->value,
            array_filter(SchoolCycle::cases(), fn (SchoolCycle $cycle) => $this->sections->contains($cycle->section())),
        ));
    }

    /**
     * The level each level leads to: the next one up in the same
     * subsystem. A level missing from the map is a final year.
     *
     * @return array<string, string>
     */
    public function successorLevels(): array
    {
        $levels = Level::where('school_id', $this->id)->orderBy('ordinal')->get()->values();
        $map = [];

        foreach ($levels as $position => $level) {
            $next = $levels->slice($position + 1)
                ->first(fn (Level $candidate) => $candidate->subsystem === $level->subsystem && $candidate->ordinal > $level->ordinal);

            if ($next) {
                $map[$level->id] = $next->id;
            }
        }

        return $map;
    }

    /**
     * Up to two letters that stand in for a missing logo.
     */
    public function initials(): string
    {
        return Str::of($this->name)->squish()->explode(' ')->take(2)
            ->map(fn (string $word): string => Str::upper(Str::substr($word, 0, 1)))
            ->implode('');
    }

    /**
     * Where the browser finds the uploaded logo, if there is one.
     */
    public function logoUrl(): ?string
    {
        return $this->logo_path ? "/storage/{$this->logo_path}" : null;
    }

    /**
     * The full address of the logo for an email. Mail apps do not draw
     * SVG, so a school with one gets its initials instead.
     */
    public function emailLogoUrl(): ?string
    {
        return $this->logo_path !== null && Str::endsWith(Str::lower($this->logo_path), '.png')
            ? Storage::disk('public')->url($this->logo_path)
            : null;
    }

    /**
     * @return array{name: string, code: string}
     */
    public function issuer(): array
    {
        return ['name' => $this->name, 'code' => $this->code];
    }
}
