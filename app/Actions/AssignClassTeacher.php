<?php

namespace App\Actions;

use App\Models\ClassSubject;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Builder;

class AssignClassTeacher
{
    /**
     * Pass a nursery or primary class's subjects on to its new class
     * teacher: those nobody teaches and those of the outgoing class
     * teacher. A subject taken by anyone else stays with them. Without
     * a new class teacher, the outgoing one's subjects have nobody.
     */
    public function handle(SchoolClass $class, ?string $outgoing): void
    {
        $incoming = $class->form_master_id;

        if ($incoming === $outgoing || ! $class->hasClassTeacher()) {
            return;
        }

        ClassSubject::where('school_class_id', $class->id)
            ->where(fn (Builder $query) => $query
                ->when($incoming !== null, fn (Builder $query) => $query->whereNull('staff_id'))
                ->when($outgoing !== null, fn (Builder $query) => $query->orWhere('staff_id', $outgoing)))
            ->update(['staff_id' => $incoming]);
    }
}
