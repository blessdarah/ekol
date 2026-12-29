<?php

namespace App\Http;

use App\Models\Enrolment;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class StudentImportDocument
{
    public const int MAX_ROWS = 5000;

    /**
     * What a spreadsheet column can be matched to. Every row goes to the
     * class chosen for the upload, so a class column is optional: when a
     * file has one, it is only checked against that class.
     */
    public const array FIELDS = [
        'full_name' => 'Full name',
        'date_of_birth' => 'Date of birth',
        'gender' => 'Gender',
        'guardian_name' => 'Guardian name',
        'guardian_phone' => 'Guardian phone',
        'place_of_birth' => 'Place of birth',
        'class' => 'Class',
    ];

    public const array OPTIONAL = ['place_of_birth', 'class'];

    /**
     * File extensions read as a spreadsheet workbook rather than as CSV.
     */
    public const array SPREADSHEET_EXTENSIONS = ['xlsx', 'xls', 'ods'];

    /**
     * Header words that suggest a field, tried in order.
     */
    protected const array HINTS = [
        'guardian_phone' => ['phone', 'tel', 'contact'],
        'guardian_name' => ['guardian', 'parent', 'father', 'mother'],
        'date_of_birth' => ['birth date', 'date of birth', 'dob', 'born'],
        'place_of_birth' => ['place'],
        'gender' => ['gender', 'sex'],
        'class' => ['class', 'form'],
        'full_name' => ['name', 'student'],
    ];

    /**
     * Header line and data rows of a stored CSV (comma or semicolon)
     * or of the first sheet of an Excel or OpenDocument workbook.
     *
     * @return array{0: list<string>, 1: list<list<string>>}
     */
    public function read(string $path): array
    {
        $lines = in_array(Str::lower(pathinfo($path, PATHINFO_EXTENSION)), static::SPREADSHEET_EXTENSIONS, true)
            ? $this->workbookLines($path)
            : $this->csvLines($path);

        if ($lines === []) {
            return [[], []];
        }

        $headers = array_shift($lines);
        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]) ?? $headers[0];

        while ($headers !== [] && end($headers) === '') {
            array_pop($headers);
        }

        $width = count($headers);

        return [
            $headers,
            array_map(fn (array $cells) => array_slice(array_pad($cells, $width, ''), 0, $width), $lines),
        ];
    }

    /**
     * @return list<list<string>>
     */
    protected function csvLines(string $path): array
    {
        $handle = Storage::disk('local')->readStream($path);

        if (! is_resource($handle)) {
            return [];
        }

        $first = (string) fgets($handle);
        $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        rewind($handle);

        $lines = [];

        while (($line = fgetcsv($handle, null, $delimiter, '"', '\\')) !== false) {
            $cells = array_map(fn (?string $cell) => trim((string) $cell), $line);

            if (implode('', $cells) !== '') {
                $lines[] = $cells;
            }
        }

        fclose($handle);

        return $lines;
    }

    /**
     * Rows of a workbook's first sheet, with date cells written as Y-m-d.
     * Cells that are only formatted are left out: one stray border on the
     * sheet's last row or column would otherwise be read as millions of
     * blank cells.
     *
     * @return list<list<string>>
     */
    protected function workbookLines(string $path): array
    {
        try {
            $file = Storage::disk('local')->path($path);
            $sheet = IOFactory::createReaderForFile($file)->setReadEmptyCells(false)->load($file)->getSheet(0);
        } catch (\Throwable) {
            return [];
        }

        $lines = [];
        $lastColumn = $sheet->getHighestDataColumn();

        foreach ($sheet->getRowIterator(1, $sheet->getHighestDataRow()) as $row) {
            $cellIterator = $row->getCellIterator('A', $lastColumn);
            $cellIterator->setIterateOnlyExistingCells(false);
            $cells = [];

            foreach ($cellIterator as $cell) {
                $cells[] = $this->cellText($cell);
            }

            if (implode('', $cells) !== '') {
                $lines[] = $cells;
            }
        }

        return $lines;
    }

    protected function cellText(Cell $cell): string
    {
        try {
            $value = $cell->getCalculatedValue();
        } catch (\Throwable) {
            $value = $cell->getValue();
        }

        if (is_numeric($value) && Date::isDateTime($cell)) {
            return Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }

        if (is_float($value) && floor($value) === $value && abs($value) < PHP_INT_MAX) {
            return (string) (int) $value;
        }

        return trim(is_scalar($value) || $value instanceof \Stringable ? (string) $value : '');
    }

    /**
     * @param  list<string>  $headers
     * @return array<string, int|null>
     */
    public function guess(array $headers): array
    {
        $guess = array_fill_keys(array_keys(static::FIELDS), null);
        $taken = [];

        foreach (static::HINTS as $field => $words) {
            foreach ($headers as $index => $header) {
                if (! in_array($index, $taken, true) && Str::contains(Str::lower($header), $words)) {
                    $guess[$field] = $index;
                    $taken[] = $index;

                    break;
                }
            }
        }

        return $guess;
    }

    /**
     * Read every row through the mapping and say whether it can be
     * imported into the class, needs fixing, or looks like a student
     * already here.
     *
     * @param  list<list<string>>  $rows
     * @param  array<string, int>  $mapping
     * @return list<array{row: int, name: string, status: string, problem: string|null, date_of_birth: string|null, gender: string|null, guardian_name: string, guardian_phone: string, place_of_birth: string|null}>
     */
    public function analyse(School $school, SchoolClass $class, array $rows, array $mapping): array
    {
        $taken = Enrolment::where('school_class_id', $class->id)->count();
        $existing = Student::where('school_id', $school->id)
            ->get(['full_name', 'date_of_birth', 'admission_no'])
            ->keyBy(fn (Student $student) => Str::lower($student->full_name).'|'.$student->date_of_birth->toDateString());
        $seen = [];
        $report = [];

        foreach ($rows as $index => $cells) {
            $cell = fn (string $field) => isset($mapping[$field]) ? trim($cells[$mapping[$field]] ?? '') : '';
            $name = preg_replace('/\s+/', ' ', $cell('full_name')) ?? '';
            $born = $this->date($cell('date_of_birth'));
            $gender = $this->gender($cell('gender'));
            $written = $cell('class');
            $phone = $cell('guardian_phone');
            $digits = strlen(preg_replace('/\D+/', '', $phone) ?? '');
            $key = Str::lower($name).'|'.$born;
            $status = 'fix';

            $problem = match (true) {
                $name === '' => $this->say('Name is missing'),
                $cell('date_of_birth') === '' => $this->say('Date of birth is missing'),
                $born === null => $this->say('Date of birth ":value" is not a date', ['value' => $cell('date_of_birth')]),
                $gender === null => $this->say('Gender ":value" is not boy or girl', ['value' => $cell('gender')]),
                $written !== '' && Str::lower(Str::squish($written)) !== Str::lower(Str::squish($class->name)) => $this->say('Class is ":written", not ":class"', ['written' => $written, 'class' => $class->name]),
                $cell('guardian_name') === '' => $this->say('Guardian name is missing'),
                $digits < 9 => $this->say('Guardian phone has :digits digits, not 9', ['digits' => $digits]),
                default => null,
            };

            if ($problem === null) {
                if ($existing->has($key)) {
                    $status = 'duplicate';
                    $problem = $this->say('Same name and birth date as :matricule', ['matricule' => $existing->get($key)?->admission_no]);
                } elseif (isset($seen[$key])) {
                    $status = 'duplicate';
                    $problem = $this->say('Same name and birth date as row :row', ['row' => $seen[$key]]);
                } elseif ($taken >= $class->capacity) {
                    $problem = $this->say('Class ":class" is full, :taken of :capacity', ['class' => $class->name, 'taken' => $taken, 'capacity' => $class->capacity]);
                } else {
                    $status = 'ready';
                    $taken++;
                    $seen[$key] = $index + 2;
                }
            }

            $report[] = [
                'row' => $index + 2,
                'name' => $name !== '' ? $name : '—',
                'status' => $status,
                'problem' => $problem,
                'date_of_birth' => $born,
                'gender' => $gender,
                'guardian_name' => $cell('guardian_name'),
                'guardian_phone' => $phone,
                'place_of_birth' => $cell('place_of_birth') !== '' ? $cell('place_of_birth') : null,
            ];
        }

        return $report;
    }

    protected function date(string $value): ?string
    {
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y'] as $format) {
            try {
                $date = Carbon::createFromFormat('!'.$format, $value);
            } catch (\Throwable) {
                continue;
            }

            if ($date && $date->format($format) === $value && $date->isPast()) {
                return $date->toDateString();
            }
        }

        return null;
    }

    protected function gender(string $value): ?string
    {
        return match (Str::lower($value)) {
            'f', 'female', 'girl', 'fille', 'féminin' => 'female',
            'm', 'male', 'boy', 'garçon', 'masculin' => 'male',
            default => null,
        };
    }

    /**
     * What is wrong with a row, in the reader's language.
     *
     * @param  array<string, string|int|null>  $replace
     */
    protected function say(string $key, array $replace = []): string
    {
        $text = __($key, $replace);

        return is_string($text) ? $text : $key;
    }
}
