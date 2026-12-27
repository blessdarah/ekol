<?php

namespace App\Http\Requests\Fees;

use App\Http\Requests\SchoolRequest;

class RefuseMinistryReceiptRequest extends SchoolRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage-fees');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => __('Say why, so the family can be told what to correct.'),
        ];
    }
}
