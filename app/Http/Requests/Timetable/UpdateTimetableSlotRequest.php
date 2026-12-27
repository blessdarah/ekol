<?php

namespace App\Http\Requests\Timetable;

use Illuminate\Validation\Rule;

class UpdateTimetableSlotRequest extends TermRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'weekday' => ['sometimes', 'required_with:period_id', 'integer', $this->schoolDay()],
            'period_id' => ['sometimes', 'required_with:weekday', $this->teachingPeriod()],
            'staff_id' => ['sometimes', 'nullable', $this->teacher()],
            'room_id' => ['sometimes', 'nullable', Rule::exists('rooms', 'id')->where('school_id', $this->school()->id)->whereNull('deleted_at')],
            'is_locked' => ['sometimes', 'boolean'],
        ];
    }
}
