<?php

namespace App\Http\Requests\Schemes;

use App\Http\Requests\SchoolRequest;

/**
 * A scheme handed in, with a note for the approver if the teacher
 * wants to explain something.
 */
class SubmitSchemeRequest extends SchoolRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
