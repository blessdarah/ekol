<?php

namespace App\Http\Requests\Schemes;

use App\Http\Requests\SchoolRequest;
use App\Models\Scheme;
use Illuminate\Validation\Rule;

/**
 * How a teacher begins a scheme: from the syllabus, from another of
 * their schemes, from a template upload, or blank.
 */
class StartSchemeRequest extends SchoolRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'from' => ['required', 'string', Rule::in(Scheme::STARTS)],
            'copy_from' => ['nullable', 'required_if:from,'.Scheme::START_COPY, 'string'],
            'file' => ['nullable', 'required_if:from,'.Scheme::START_TEMPLATE, 'file', 'extensions:csv,txt,xlsx,xls,ods', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'copy_from.required_if' => __('Choose one of your schemes to copy.'),
            'file.required_if' => __('Upload a file with the topics for your scheme.'),
            'file.extensions' => __('The file must be a spreadsheet (.xlsx, .xls, .ods) or a CSV.'),
        ];
    }
}
