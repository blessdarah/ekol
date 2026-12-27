<?php

namespace App\Http\Requests\Students;

use App\Http\Requests\SchoolRequest;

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
            'file' => ['required', 'file', 'extensions:csv,txt,xlsx,xls,ods', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.extensions' => __('Upload an Excel (.xlsx, .xls), OpenDocument (.ods) or CSV file.'),
        ];
    }
}
