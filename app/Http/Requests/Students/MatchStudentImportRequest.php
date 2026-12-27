<?php

namespace App\Http\Requests\Students;

use App\Http\Controllers\StudentImportController;
use App\Http\Requests\SchoolRequest;
use App\Http\StudentImportDocument;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Which column of the uploaded file holds each student field.
 */
class MatchStudentImportRequest extends SchoolRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage-students');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(StudentImportDocument $document): array
    {
        $path = (string) $this->session()->get(StudentImportController::SESSION_KEY.'.path', '');

        abort_unless($path !== '' && Storage::disk('local')->exists($path), 404);

        [$headers] = $document->read($path);
        $rules = [];

        foreach (array_keys(StudentImportDocument::FIELDS) as $field) {
            $rules["mapping.{$field}"] = [
                in_array($field, StudentImportDocument::OPTIONAL, true) ? 'nullable' : 'required',
                'integer',
                Rule::in(array_keys($headers)),
            ];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mapping.*.required' => __('Choose the column that holds this.'),
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $mapping = $this->mapping();

                if ($validator->errors()->isEmpty() && count($mapping) !== count(array_unique($mapping))) {
                    $validator->errors()->add('mapping', __('Two fields point at the same column. Each needs its own.'));
                }
            },
        ];
    }

    /**
     * The column of each field that was matched.
     *
     * @return array<string, int>
     */
    public function mapping(): array
    {
        $mapping = [];

        foreach (array_keys(StudentImportDocument::FIELDS) as $field) {
            $column = $this->input("mapping.{$field}");

            if ($column !== null && $column !== '') {
                $mapping[$field] = (int) $column;
            }
        }

        return $mapping;
    }
}
