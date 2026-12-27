<?php

namespace App\Http\Requests\Schemes;

use App\Http\Requests\SchoolRequest;

/**
 * A teacher moving a sub-topic to a week, or back to the unplaced list,
 * or changing the periods it takes.
 */
class PlaceSchemeItemRequest extends SchoolRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'week' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:20'],
            'periods' => ['sometimes', 'integer', 'min:1', 'max:30'],
        ];
    }
}
