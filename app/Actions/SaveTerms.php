<?php

namespace App\Actions;

use App\Models\AcademicYear;
use App\Models\AuditEvent;
use App\Models\School;
use App\Models\Term;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SaveTerms
{
    /**
     * Save the terms of one academic year, all of them or none. Rows
     * without an id are added.
     *
     * @param  list<array{id?: string|null, label: string, sequence: int|string, starts_on: string, ends_on: string, week_count: int|string}>  $rows
     */
    public function handle(School $school, ?User $actor, AcademicYear $year, array $rows): void
    {
        abort_unless($year->school_id === $school->id, 404);

        DB::transaction(function () use ($school, $actor, $year, $rows) {
            AcademicYear::whereKey($year->id)->lockForUpdate()->firstOrFail();
            $terms = Term::where('academic_year_id', $year->id)->get()->keyBy('id');

            // A year has each number once, so terms that trade numbers let
            // go of their old ones first. The loaded models still know the
            // old number, which keeps the marks lock in force below.
            foreach ($rows as $row) {
                $term = $terms->get($row['id'] ?? '');

                if ($term && $term->sequence !== (int) $row['sequence']) {
                    Term::whereKey($term->id)->update(['sequence' => -$term->sequence]);
                }
            }

            foreach ($rows as $row) {
                $id = $row['id'] ?? null;
                unset($row['id']);

                if ($id !== null) {
                    $terms->findOrFail($id)->update($row);

                    continue;
                }

                Term::create(['school_id' => $school->id, 'academic_year_id' => $year->id, ...$row]);
            }

            AuditEvent::record($school, $actor, 'term', $year->id, 'terms_saved', ['count' => count($rows)]);
        });
    }
}
