<?php

namespace App\Http\Requests\Timetable;

class StoreTimetableSlotRequest extends TermRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'lesson_id' => ['required', 'uuid'],
            'weekday' => ['required', 'integer', $this->schoolDay()],
            'period_id' => ['required', $this->teachingPeriod()],
        ];
    }
}
