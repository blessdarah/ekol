<?php

namespace App\Http\Requests\Students;

use App\Http\Requests\SchoolRequest;
use Illuminate\Validation\Rule;

class UploadStudentImportRequest extends SchoolRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage-students');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'class_id' => ['required', 'uuid', Rule::exists('school_classes', 'id')
                ->where('school_id', $this->school()->id)
                ->where('academic_year_id', $this->schoolContext()->year()?->id)],
            'file' => ['required', 'file', 'extensions:csv,txt,xlsx,xls,ods', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'class_id.*' => __('Choose one of this year’s classes.'),
            'file.extensions' => __('Upload an Excel (.xlsx, .xls), OpenDocument (.ods) or CSV file.'),
        ];
    }
}
