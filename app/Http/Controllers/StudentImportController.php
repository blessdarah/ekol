<?php

namespace App\Http\Controllers;

use App\Actions\Students\ImportStudents;
use App\Http\Requests\Students\MatchStudentImportRequest;
use App\Http\Requests\Students\UploadStudentImportRequest;
use App\Http\SchoolContext;
use App\Http\StudentImportDocument;
use App\Http\StudentImportTemplate;
use App\Http\StudentRegistrationForm;
use App\Models\Enrolment;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentImportController extends Controller
{
    public const string SESSION_KEY = 'student_import';

    public function __construct(SchoolContext $schoolContext, private StudentImportDocument $document)
    {
        parent::__construct($schoolContext);
    }

    public function show(Request $request): Response
    {
        $school = $this->schoolContext->school();
        $year = $this->schoolContext->year();
        $state = $this->state($request);
        $props = [
            'yearLabel' => $year?->label,
            'hasYear' => $year !== null,
            'fields' => collect(StudentImportDocument::FIELDS)->map(fn (string $label, string $key) => [
                'key' => $key,
                'label' => $label,
                'required' => ! in_array($key, StudentImportDocument::OPTIONAL, true),
            ])->values(),
        ];
        $asked = (string) $request->query('class', '');

        if (! $state || ($asked !== '' && $asked !== $state['class']->id)) {
            $classes = StudentRegistrationForm::classes($school, $year);
            $students = Enrolment::whereIn('school_class_id', $classes->modelKeys())
                ->selectRaw('school_class_id, COUNT(*) as total')
                ->groupBy('school_class_id')
                ->pluck('total', 'school_class_id');

            return Inertia::render('students/import', [
                ...$props,
                'step' => 'upload',
                'chosenClass' => $classes->contains('id', $asked) ? $asked : null,
                'classes' => $classes->map(fn (SchoolClass $class) => [
                    'id' => $class->id,
                    'name' => $class->name,
                    'capacity' => $class->capacity,
                    'students' => (int) ($students[$class->id] ?? 0),
                ])->values(),
            ]);
        }

        $props['className'] = $state['class']->name;

        [$headers, $rows] = $this->document->read($state['path']);
        $file = ['name' => $state['name'], 'rows' => count($rows), 'headers' => $headers];

        if (! $state['mapping']) {
            return Inertia::render('students/import', [
                ...$props,
                'step' => 'match',
                'file' => $file,
                'sample' => array_slice($rows, 0, 3),
                'guess' => $this->document->guess($headers),
            ]);
        }

        $report = $this->document->analyse($school, $state['class'], $rows, $state['mapping']);
        $problems = array_values(array_filter($report, fn (array $row) => $row['status'] !== 'ready'));

        return Inertia::render('students/import', [
            ...$props,
            'step' => 'check',
            'file' => $file,
            'mapping' => collect($state['mapping'])
                ->map(fn (int $column, string $field) => ['field' => StudentImportDocument::FIELDS[$field], 'column' => $headers[$column] ?? '—'])
                ->values(),
            'nextMatricule' => Student::nextMatricule($school, today()),
            'report' => [
                'rows' => count($report),
                'ready' => count($report) - count($problems),
                'fix' => count(array_filter($problems, fn (array $row) => $row['status'] === 'fix')),
                'duplicates' => count(array_filter($problems, fn (array $row) => $row['status'] === 'duplicate')),
                'problems' => array_map(fn (array $row) => [
                    'row' => $row['row'],
                    'name' => $row['name'],
                    'status' => $row['status'],
                    'problem' => $row['problem'],
                ], $problems),
            ],
        ]);
    }

    public function upload(UploadStudentImportRequest $request): RedirectResponse
    {
        $school = $this->schoolContext->school();

        $this->forget($request);

        $upload = $request->file('file');
        $extension = Str::lower($upload->getClientOriginalExtension());
        $extension = in_array($extension, StudentImportDocument::SPREADSHEET_EXTENSIONS, true) ? $extension : 'csv';
        $path = $upload->storeAs("imports/{$school->id}", Str::uuid7().'.'.$extension, 'local');
        [$headers, $rows] = $this->document->read((string) $path);

        if ($headers === [] || $rows === []) {
            Storage::disk('local')->delete((string) $path);

            throw ValidationException::withMessages([
                'file' => __('That file could not be read, or has no rows under its header line.'),
            ]);
        }

        if (count($rows) > StudentImportDocument::MAX_ROWS) {
            Storage::disk('local')->delete((string) $path);

            throw ValidationException::withMessages([
                'file' => __('That file has more than :max rows. Split it and import in parts.', ['max' => number_format(StudentImportDocument::MAX_ROWS)]),
            ]);
        }

        $request->session()->put(static::SESSION_KEY, [
            'path' => $path,
            'name' => $upload->getClientOriginalName(),
            'class_id' => $request->validated('class_id'),
            'mapping' => null,
        ]);

        $this->notify('File uploaded. Match its columns next.');

        return redirect()->route('students.import');
    }

    public function mapping(MatchStudentImportRequest $request): RedirectResponse
    {
        $this->schoolContext->school();
        $state = $this->state($request);

        abort_unless($state !== null, 404);

        $request->session()->put(static::SESSION_KEY.'.mapping', $request->mapping());

        $this->notify('Columns matched.');

        return redirect()->route('students.import');
    }

    public function clearMapping(Request $request): RedirectResponse
    {
        $this->schoolContext->school();

        if ($this->state($request)) {
            $request->session()->put(static::SESSION_KEY.'.mapping', null);
        }

        return redirect()->route('students.import');
    }

    public function run(Request $request, ImportStudents $importStudents): RedirectResponse
    {
        $school = $this->schoolContext->school();
        $year = $this->schoolContext->year();
        $state = $this->state($request);

        abort_unless($state !== null && $state['mapping'] !== null && $year !== null, 404);

        [, $rows] = $this->document->read($state['path']);
        $ready = array_filter(
            $this->document->analyse($school, $state['class'], $rows, $state['mapping']),
            fn (array $row) => $row['status'] === 'ready',
        );
        $term = $this->schoolContext->term();
        $imported = $importStudents->handle($school, $year, $term, $request->user(), array_values(array_map(fn (array $row) => [
            'name' => $row['name'],
            'class_id' => $state['class']->id,
            'date_of_birth' => (string) $row['date_of_birth'],
            'gender' => (string) $row['gender'],
            'guardian_name' => $row['guardian_name'],
            'guardian_phone' => $row['guardian_phone'],
            'place_of_birth' => $row['place_of_birth'],
        ], $ready)), $state['name']);

        $this->forget($request);

        $this->notify(trans_choice('{1} :count student imported.|[2,*] :count students imported.', $imported, ['count' => $imported]));

        return redirect()->route('students');
    }

    public function problems(Request $request): StreamedResponse
    {
        $school = $this->schoolContext->school();
        $state = $this->state($request);

        abort_unless($state !== null && $state['mapping'] !== null, 404);

        [$headers, $rows] = $this->document->read($state['path']);
        $report = $this->document->analyse($school, $state['class'], $rows, $state['mapping']);

        return response()->streamDownload(function () use ($headers, $rows, $report) {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fputcsv($out, [...$headers, __('Problem')], escape: '\\');

            foreach ($report as $index => $row) {
                if ($row['status'] !== 'ready') {
                    fputcsv($out, [...$rows[$index], $row['problem']], escape: '\\');
                }
            }

            fclose($out);
        }, 'problem-rows.csv', ['Content-Type' => 'text/csv']);
    }

    public function template(StudentImportTemplate $studentImportTemplate): StreamedResponse
    {
        $this->schoolContext->school();
        $spreadsheet = $studentImportTemplate->build();

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'students-template.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->schoolContext->school();
        $this->forget($request);

        $this->notify('Import cleared.');

        return redirect()->route('students.import');
    }

    /**
     * The upload in progress, if its file is still there and its class is
     * still one of the school's classes this year.
     *
     * @return array{path: string, name: string, class: SchoolClass, mapping: array<string, int>|null}|null
     */
    protected function state(Request $request): ?array
    {
        $state = $request->session()->get(static::SESSION_KEY);

        if (! is_array($state) || ! Storage::disk('local')->exists((string) ($state['path'] ?? ''))) {
            return null;
        }

        $class = SchoolClass::where('school_id', $this->schoolContext->school()->id)
            ->where('academic_year_id', $this->schoolContext->year()?->id)
            ->whereKey($state['class_id'] ?? null)
            ->first();

        if (! $class) {
            return null;
        }

        return [
            'path' => (string) $state['path'],
            'name' => (string) $state['name'],
            'class' => $class,
            'mapping' => is_array($state['mapping'] ?? null) ? $state['mapping'] : null,
        ];
    }

    protected function forget(Request $request): void
    {
        $state = $request->session()->pull(static::SESSION_KEY);

        if (is_array($state) && isset($state['path'])) {
            Storage::disk('local')->delete((string) $state['path']);
        }
    }
}
