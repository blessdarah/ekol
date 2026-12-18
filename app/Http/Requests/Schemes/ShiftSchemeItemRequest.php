<?php

namespace App\Http\Requests\Schemes;

use App\Http\Requests\SchoolRequest;
use Illuminate\Validation\Rule;

/**
 * A sub-topic moved one place up or down among those of its week.
 */
class ShiftSchemeItemRequest extends SchoolRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'direction' => ['required', Rule::in(['up', 'down'])],
        ];
    }
}
