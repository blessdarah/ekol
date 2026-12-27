<?php

namespace App\Http\Requests\Schemes;

use App\Http\Requests\SchoolRequest;

/**
 * Sub-topics not placed yet that the teacher puts into one week.
 */
class FillSchemeWeekRequest extends SchoolRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*' => ['string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => __('Choose at least one sub-topic that is not placed yet.'),
        ];
    }
}
