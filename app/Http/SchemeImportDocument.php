<?php

namespace App\Http;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Reads a CSV or spreadsheet uploaded by a teacher to start a scheme
 * of work from a template: positional columns Topic, Sub-topic, Periods.
 */
class SchemeImportDocument
{
    public const array SPREADSHEET_EXTENSIONS = ['xlsx', 'xls', 'ods'];

    /**
     * Parse the file into a list of items ready for scheme creation.
     *
     * @return list<array{topic: string, name: string|null, periods: int, problem: string|null}>
     */
    public function parse(string $path): array
    {
        $lines = in_array(Str::lower(pathinfo($path, PATHINFO_EXTENSION)), static::SPREADSHEET_EXTENSIONS, true)
            ? $this->workbookLines($path)
            : $this->csvLines($path);

        if ($lines === []) {
            return [];
        }

        // Drop the header row.
        array_shift($lines);

        $items = [];

        foreach ($lines as $cells) {
            $topic = trim($cells[0] ?? '');
            $name = trim($cells[1] ?? '');
            $periods = trim($cells[2] ?? '');

            if ($topic === '' && $name === '' && $periods === '') {
                continue;
            }

            if ($topic === '') {
                $items[] = ['topic' => '', 'name' => null, 'periods' => 1, 'problem' => __('Topic is missing')];

                continue;
            }

            $items[] = [
                'topic' => $topic,
                'name' => $name !== '' ? $name : null,
                'periods' => is_numeric($periods) && (int) $periods > 0 ? (int) $periods : 1,
                'problem' => null,
            ];
        }

        return $items;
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
     * @return list<list<string>>
     */
    protected function workbookLines(string $path): array
    {
        try {
            $sheet = IOFactory::load(Storage::disk('local')->path($path))->getSheet(0);
        } catch (\Throwable) {
            return [];
        }

        $lines = [];

        foreach ($sheet->getRowIterator() as $row) {
            $cellIterator = $row->getCellIterator();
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

        if (is_float($value) && floor($value) === $value && abs($value) < PHP_INT_MAX) {
            return (string) (int) $value;
        }

        return trim(is_scalar($value) || $value instanceof \Stringable ? (string) $value : '');
    }
}
