<?php

namespace App\Http\Requests\TeachingLogs;

use App\Http\Requests\SchoolRequest;

/**
 * A dated note correcting a log that has been submitted.
 */
class AddLogCorrectionRequest extends SchoolRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'note' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'note.required' => __('Say what needs correcting.'),
        ];
    }
}
