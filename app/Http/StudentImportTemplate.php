<?php

namespace App\Http;

use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * The workbook a school fills in to import students: one header row,
 * an example row, and dropdowns for gender and the school's classes.
 */
class StudentImportTemplate
{
    /**
     * Rows below the header that carry the dropdowns and column formats.
     */
    public const int FILLABLE_ROWS = 1000;

    public const array HEADERS = ['Full name', 'Date of birth', 'Gender', 'Class', 'Guardian name', 'Guardian phone', 'Place of birth'];

    public const array GENDERS = ['Girl', 'Boy'];

    /**
     * @param  array<int, string>  $classNames  classes of the current academic year
     */
    public function build(array $classNames): Spreadsheet
    {
        $classNames = array_values($classNames);
        $spreadsheet = new Spreadsheet;
        $students = $spreadsheet->getActiveSheet()->setTitle('Students');
        $lastRow = static::FILLABLE_ROWS + 1;

        $students->fromArray(static::HEADERS);
        $students->fromArray(['Tabi Nkwain Grace', '2010-03-14', 'Girl', $classNames[0] ?? 'Form 1 A', 'Tabi Nkwain', '+237 670 14 52 08', 'Bamenda'], null, 'A2');
        $students->getStyle('A1:G1')->getFont()->setBold(true);
        $students->freezePane('A2');
        $students->getStyle("B2:B{$lastRow}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $students->getStyle("F2:F{$lastRow}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);

        foreach (range('A', 'G') as $column) {
            $students->getColumnDimension($column)->setWidth($column === 'A' ? 28 : 18);
        }

        $this->dropdown($students, "C2:C{$lastRow}", '"'.implode(',', static::GENDERS).'"', 'Choose Girl or Boy.');

        if ($classNames !== []) {
            $lists = $spreadsheet->createSheet()->setTitle('Classes');
            $lists->fromArray(array_map(fn (string $name) => [$name], $classNames));
            $lists->setSheetState(Worksheet::SHEETSTATE_HIDDEN);

            $this->dropdown($students, "D2:D{$lastRow}", 'Classes!$A$1:$A$'.count($classNames), 'Choose one of the school’s classes.');
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    protected function dropdown(Worksheet $sheet, string $range, string $source, string $error): void
    {
        $validation = new DataValidation;
        $validation->setType(DataValidation::TYPE_LIST)
            ->setErrorStyle(DataValidation::STYLE_STOP)
            ->setAllowBlank(true)
            ->setShowDropDown(true)
            ->setShowErrorMessage(true)
            ->setErrorTitle('Not in the list')
            ->setError($error)
            ->setFormula1($source);

        $sheet->setDataValidation($range, $validation);
    }
}
