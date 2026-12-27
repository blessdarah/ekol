<?php

namespace App\Actions\Enrolment;

use App\Actions\Fees\BillYearlyFees;
use App\Enums\EnrolmentStatus;
use App\Models\AcademicYear;
use App\Models\AuditEvent;
use App\Models\Enrolment;
use App\Models\Level;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class PlaceStudents
{
    public function __construct(private BillYearlyFees $billing) {}

    /**
     * Seat the chosen students in one class. The year, the class and the
     * students' enrolment rows are locked before the seats are counted, so
     * two registrars filling the last seats at once cannot overfill it.
     *
     * @param  list<string>  $enrolmentIds
     */
    public function inClass(School $school, AcademicYear $next, string $classId, array $enrolmentIds, ?User $actor): void
    {
        $this->assertYear($school, $next);

        DB::transaction(function () use ($actor, $school, $next, $classId, $enrolmentIds) {
            $year = $this->lockYear($school, $next);
            $class = SchoolClass::where('school_id', $school->id)->where('academic_year_id', $year->id)
                ->whereKey($classId)->lockForUpdate()->firstOrFail();
            $enrolments = Enrolment::where('academic_year_id', $year->id)
                ->whereHas('student', fn ($query) => $query->where('school_id', $school->id))
                ->where('level_id', $class->level_id)
                ->whereNull('school_class_id')
                ->whereIn('id', $enrolmentIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($enrolments->count() !== count($enrolmentIds)) {
                throw ValidationException::withMessages([
                    'enrolment_ids' => __('Some of those students are no longer waiting for a :name place. Reload and try again.', ['name' => $class->name]),
                ]);
            }

            $free = $class->capacity - Enrolment::where('school_class_id', $class->id)->count();

            if ($enrolments->count() > $free) {
                throw ValidationException::withMessages([
                    'class_id' => $free > 0
                        ? __(':name has room for :free more, not :count.', ['name' => $class->name, 'free' => $free, 'count' => $enrolments->count()])
                        : __(':name is full. Choose another class or add one.', ['name' => $class->name]),
                ]);
            }

            foreach ($enrolments as $enrolment) {
                $this->seat($school, $year, $enrolment, $class);
            }

            AuditEvent::record($school, $actor, 'school_class', $class->id, 'students_placed', [
                'students' => $enrolments->count(),
                'year' => $year->label,
            ]);
        });
    }

    /**
     * Fill the level's classes from its waiting students, emptiest class
     * first. Seats and waiting students are read under lock, see inClass.
     */
    public function acrossLevel(School $school, AcademicYear $next, string $levelId, ?User $actor): void
    {
        $this->assertYear($school, $next);
        Level::where('school_id', $school->id)->whereKey($levelId)->firstOrFail();

        DB::transaction(function () use ($actor, $school, $next, $levelId) {
            $year = $this->lockYear($school, $next);
            $classes = SchoolClass::where('school_id', $school->id)->where('academic_year_id', $year->id)
                ->where('level_id', $levelId)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($classes->isEmpty()) {
                throw ValidationException::withMessages(['level_id' => __('This level has no classes yet. Add one first.')]);
            }

            $seats = Enrolment::whereIn('school_class_id', $classes->modelKeys())
                ->selectRaw('school_class_id, COUNT(*) as total')->groupBy('school_class_id')
                ->pluck('total', 'school_class_id');
            $taken = $classes->mapWithKeys(fn (SchoolClass $class) => [$class->id => (int) $seats->get($class->id, 0)])->all();
            $classes = $classes->sortBy('name')->values();

            $waiting = Enrolment::where('academic_year_id', $year->id)
                ->whereHas('student', fn ($query) => $query->where('school_id', $school->id))
                ->where('level_id', $levelId)
                ->whereNull('school_class_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->with('student:id,full_name')
                ->get()
                ->sortBy(fn (Enrolment $enrolment) => $enrolment->student?->full_name)
                ->values();

            $placed = 0;

            foreach ($waiting as $enrolment) {
                $class = $classes
                    ->filter(fn (SchoolClass $candidate) => $taken[$candidate->id] < $candidate->capacity)
                    ->sortBy(fn (SchoolClass $candidate) => $taken[$candidate->id])
                    ->first();

                if (! $class) {
                    break;
                }

                $this->seat($school, $year, $enrolment, $class);
                $taken[$class->id]++;
                $placed++;
            }

            AuditEvent::record($school, $actor, 'level', $levelId, 'students_placed', [
                'students' => $placed,
                'year' => $year->label,
            ]);
        });
    }

    public function clearClass(School $school, AcademicYear $next, string $classId, ?User $actor): void
    {
        $this->assertYear($school, $next);

        DB::transaction(function () use ($actor, $school, $next, $classId) {
            $year = $this->lockYear($school, $next);
            SchoolClass::where('school_id', $school->id)->where('academic_year_id', $year->id)
                ->whereKey($classId)->lockForUpdate()->firstOrFail();

            if ($year->enrolment_confirmed_at !== null) {
                throw ValidationException::withMessages([
                    'class_id' => __('Enrolment is confirmed, so a class can no longer be emptied.'),
                ]);
            }

            $moved = Enrolment::where('school_class_id', $classId)
                ->update(['school_class_id' => null, 'status' => EnrolmentStatus::Admitted]);

            AuditEvent::record($school, $actor, 'school_class', $classId, 'students_unplaced', ['students' => $moved]);
        });
    }

    /**
     * Put a student in a class. Before confirmation they are Placed;
     * afterwards a late arrival is Enrolled straight away.
     */
    protected function seat(School $school, AcademicYear $next, Enrolment $enrolment, SchoolClass $class): void
    {
        $confirmed = $next->enrolment_confirmed_at !== null;

        $enrolment->update([
            'school_class_id' => $class->id,
            'status' => $confirmed ? EnrolmentStatus::Enrolled : EnrolmentStatus::Placed,
        ]);

        if ($confirmed) {
            $this->billing->billPlacement($school, $next, $enrolment);
        }
    }

    /**
     * Lock the year's row first, as ConfirmEnrolment does, so placement
     * and confirmation serialise and a seat is billed if, and only if,
     * enrolment is confirmed. Locks are always taken year, then class,
     * then the student (in BillYearlyFees::billPlacement).
     */
    private function lockYear(School $school, AcademicYear $next): AcademicYear
    {
        return AcademicYear::where('school_id', $school->id)->whereKey($next->id)->lockForUpdate()->firstOrFail();
    }

    private function assertYear(School $school, AcademicYear $next): void
    {
        if ($next->school_id !== $school->id) {
            throw new InvalidArgumentException('The academic year must belong to the school.');
        }
    }
}
