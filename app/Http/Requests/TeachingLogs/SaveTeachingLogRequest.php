<?php

namespace App\Http\Requests\TeachingLogs;

use App\Http\Requests\SchoolRequest;
use App\Models\TeachingLogItem;
use Illuminate\Validation\Rule;

/**
 * A lesson log saved as a draft while the teacher writes it, or
 * submitted. What is required to submit is checked by the controller,
 * since a draft may be half written.
 */
class SaveTeachingLogRequest extends SchoolRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'topic' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['array', 'max:60'],
            'items.*.id' => ['required', 'string', 'distinct'],
            'items.*.coverage' => ['required', Rule::in(TeachingLogItem::COVERAGES)],
            'submit' => ['boolean'],
        ];
    }

    /**
     * The sub-topics ticked, and how much of each was covered.
     *
     * @return list<array{id: string, coverage: string}>
     */
    public function coveredItems(): array
    {
        return array_values($this->validated('items') ?? []);
    }
}
