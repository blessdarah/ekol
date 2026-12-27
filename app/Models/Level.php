<?php

namespace App\Models;

use App\Enums\SchoolCycle;
use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $school_id
 * @property string $name
 * @property string|null $code
 * @property int $ordinal
 * @property SchoolCycle $cycle
 * @property string|null $subsystem
 * @property bool $uses_series
 * @property Carbon|null $deleted_at
 */
class Level extends Model
{
    public const array SUBSYSTEMS = ['anglophone', 'francophone'];

    use BelongsToSchool, HasUuids, SoftDeletes;

    protected $fillable = [
        'school_id',
        'name',
        'code',
        'ordinal',
        'cycle',
        'subsystem',
        'uses_series',
    ];

    /**
     * Series are a GCE high school idea; nothing else may turn them on.
     */
    public static function seriesAllowed(SchoolCycle|string $cycle, ?string $subsystem): bool
    {
        $cycle = $cycle instanceof SchoolCycle ? $cycle : SchoolCycle::from($cycle);

        return $cycle === SchoolCycle::HighSchool && $subsystem === 'anglophone';
    }

    /**
     * Put a school's levels in the order students climb them: by cycle,
     * keeping the order they already have inside each cycle. Promotion
     * follows this order, so it is set again whenever levels are added.
     */
    public static function arrange(School $school): void
    {
        static::withTrashed()
            ->where('school_id', $school->id)
            ->orderBy('ordinal')
            ->get()
            ->sortBy(fn (Level $level) => $level->cycle->position())
            ->values()
            ->each(fn (Level $level, int $position) => $level->update(['ordinal' => $position + 1]));
    }

    /**
     * Levels whose classes sit assessments: all but nursery.
     *
     * @param  Builder<Level>  $query
     */
    public function scopeAssessed(Builder $query): void
    {
        $query->whereIn('cycle', SchoolCycle::assessed());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cycle' => SchoolCycle::class,
            'uses_series' => 'boolean',
        ];
    }

    /**
     * @return HasMany<SchoolClass, $this>
     */
    public function schoolClasses(): HasMany
    {
        return $this->hasMany(SchoolClass::class);
    }

    /**
     * @return HasMany<Series, $this>
     */
    public function series(): HasMany
    {
        return $this->hasMany(Series::class);
    }

    /**
     * @return HasMany<Coefficient, $this>
     */
    public function coefficients(): HasMany
    {
        return $this->hasMany(Coefficient::class);
    }

    /**
     * @return HasMany<FeePlan, $this>
     */
    public function feePlans(): HasMany
    {
        return $this->hasMany(FeePlan::class);
    }
}
