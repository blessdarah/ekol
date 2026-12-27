<?php

namespace App\Actions\Fees;

use App\Enums\EnrolmentStatus;
use App\Models\AcademicYear;
use App\Models\AuditEvent;
use App\Models\Enrolment;
use App\Models\FeePlan;
use App\Models\Invoice;
use App\Models\Level;
use App\Models\School;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BillYearlyFees
{
    public function billEnrolled(School $school, AcademicYear $year, Term $term, ?User $actor, ?string $levelId = null): int
    {
        $this->assertYear($school, $year);
        if ($term->academic_year_id !== $year->id || $term->school_id !== $school->id) {
            throw new InvalidArgumentException('The billing term must belong to the school year.');
        }

        if ($levelId !== null) {
            Level::where('school_id', $school->id)->whereKey($levelId)->firstOrFail();
        }

        return DB::transaction(function () use ($school, $year, $term, $actor, $levelId) {
            $terms = Term::where('academic_year_id', $year->id)->pluck('id');
            $plans = $this->plans($school, $year)->get()->keyBy('level_id');
            $enrolled = fn () => Enrolment::where('academic_year_id', $year->id)
                ->where('status', EnrolmentStatus::Enrolled)
                ->whereHas('student', fn (Builder $query) => $query->where('school_id', $school->id));

            $this->lockStudents($school, $enrolled()->select('student_id'));

            $enrolments = $enrolled()
                ->with(['schoolClass', 'student.invoices' => fn ($query) => $query->whereIn('term_id', $terms)])
                ->get();
            $returning = Enrolment::whereIn('student_id', $enrolled()->select('student_id'))
                ->whereIn('academic_year_id', AcademicYear::where('school_id', $school->id)
                    ->whereDate('starts_on', '<', $year->starts_on->toDateString())
                    ->select('id'))
                ->distinct()
                ->pluck('student_id')
                ->flip();
            $billed = 0;

            foreach ($enrolments as $enrolment) {
                $level = (string) ($enrolment->level_id ?? $enrolment->schoolClass?->level_id);
                $student = $enrolment->student;
                $plan = $plans->get($level);

                if (! $student || ! $plan || ($levelId && $levelId !== $level)) {
                    continue;
                }
                if ($student->invoices->isNotEmpty()) {
                    continue;
                }

                $plan->billTo($student, $term, newStudent: ! $returning->has($student->id));
                $billed++;
            }

            AuditEvent::record($school, $actor, 'academic_year', $year->id, 'students_billed', ['students' => $billed, 'level_id' => $levelId]);

            return $billed;
        });
    }

    public function billPlacement(School $school, AcademicYear $year, Enrolment $enrolment): void
    {
        $this->assertYear($school, $year);
        if ($enrolment->academic_year_id !== $year->id || ! $enrolment->student()->where('school_id', $school->id)->exists()) {
            throw new InvalidArgumentException('The enrolment must belong to the school year.');
        }

        DB::transaction(function () use ($school, $year, $enrolment) {
            $student = Student::where('school_id', $school->id)->whereKey($enrolment->student_id)->lockForUpdate()->first();
            $terms = Term::where('school_id', $school->id)->where('academic_year_id', $year->id)->orderBy('sequence')->get();
            $term = $terms->first();
            $level = $enrolment->level_id ?? $enrolment->loadMissing('schoolClass')->schoolClass?->level_id;
            $plan = $level === null ? null : $this->plans($school, $year)->where('level_id', $level)->first();

            if (! $term || ! $plan || ! $student) {
                return;
            }
            if (Invoice::where('student_id', $student->id)->whereIn('term_id', $terms->modelKeys())->exists()) {
                return;
            }

            $plan->billTo($student, $term);
        });
    }

    /**
     * Lock the students about to be billed, in a fixed order, so a
     * placement billing one of them at the same time waits for this run
     * (or this run for it) and the invoices read afterwards are current.
     *
     * @param  Builder<Enrolment>  $enrolments
     */
    private function lockStudents(School $school, Builder $enrolments): void
    {
        Student::where('school_id', $school->id)
            ->whereIn('id', $enrolments)
            ->orderBy('id')
            ->lockForUpdate()
            ->pluck('id');
    }

    /** @return Builder<FeePlan> */
    private function plans(School $school, AcademicYear $year): Builder
    {
        return FeePlan::where('school_id', $school->id)->where('academic_year_id', $year->id);
    }

    private function assertYear(School $school, AcademicYear $year): void
    {
        if ($year->school_id !== $school->id) {
            throw new InvalidArgumentException('The academic year must belong to the school.');
        }
    }
}
