<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Classes belong to one academic year; next year's classes are new rows.
 *
 * @property string $id
 * @property string $school_id
 * @property string $academic_year_id
 * @property string $level_id
 * @property string $name
 * @property string|null $form_master_id
 * @property int $capacity
 * @property string|null $stream
 * @property string|null $home_room_id
 */
class SchoolClass extends Model
{
    public const int DEFAULT_SEATS = 45;

    use BelongsToSchool, HasUuids, SoftDeletes;

    protected $table = 'school_classes';

    protected $fillable = [
        'school_id',
        'academic_year_id',
        'level_id',
        'name',
        'form_master_id',
        'capacity',
        'stream',
        'home_room_id',
    ];

    protected static function booted(): void
    {
        static::saved(function (SchoolClass $class): void {
            if ($class->isDirty(['form_master_id', 'school_id'])) {
                static::syncFormMasterFlags([$class->form_master_id, (string) $class->getRawOriginal('form_master_id')]);
            }
        });

        static::deleted(fn (SchoolClass $class) => static::syncFormMasterFlags([$class->form_master_id]));
        static::restored(fn (SchoolClass $class) => static::syncFormMasterFlags([$class->form_master_id]));
    }

    /**
     * A teacher remains a form master while any live class names them.
     *
     * @param  array<int, string|null>  $userIds
     */
    public static function syncFormMasterFlags(array $userIds): void
    {
        User::withoutGlobalScope('school')->whereKey(array_values(array_unique(array_filter($userIds))))
            ->get(['id', 'school_id', 'is_platform_admin'])
            ->each(function (User $user): void {
                $user->update([
                    'is_form_master' => static::withoutGlobalScope('school')
                        ->where('school_id', $user->school_id)
                        ->where('form_master_id', $user->id)
                        ->exists(),
                ]);
            });
    }

    /**
     * A class's name from its level and letter. A level that ends in a
     * number takes the letter straight after it ("Form 1A"); a level
     * named in words keeps the space ("Lower Sixth A").
     */
    public static function nameFor(string $level, string $letter): string
    {
        return static::tidyName("{$level} {$letter}");
    }

    /**
     * A class name as the school writes it: the letter joined to the
     * number before it, so "Form 1 A" becomes "Form 1A".
     */
    public static function tidyName(string $name): string
    {
        return preg_replace('/(\d)\s+(\p{Lu})$/u', '$1$2', trim($name)) ?? trim($name);
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return BelongsTo<Level, $this>
     */
    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    /**
     * Whether the person in charge is a class teacher, who takes the
     * class's subjects, instead of a form master.
     */
    public function hasClassTeacher(): bool
    {
        return (bool) $this->level?->cycle->section()->hasClassTeacher();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function formMaster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'form_master_id');
    }

    /**
     * @return BelongsTo<Room, $this>
     */
    public function homeRoom(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'home_room_id');
    }

    /**
     * The subjects the class takes, each with its own teacher.
     *
     * @return HasMany<ClassSubject, $this>
     */
    public function classSubjects(): HasMany
    {
        return $this->hasMany(ClassSubject::class, 'school_class_id');
    }

    /**
     * @return HasMany<Enrolment, $this>
     */
    public function enrolments(): HasMany
    {
        return $this->hasMany(Enrolment::class, 'school_class_id');
    }

    /**
     * @return HasMany<Assessment, $this>
     */
    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class);
    }

    /**
     * @return HasMany<TimetableSlot, $this>
     */
    public function timetableSlots(): HasMany
    {
        return $this->hasMany(TimetableSlot::class);
    }
}
