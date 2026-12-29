<?php

namespace App\Http;

use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * The workbook a school fills in to import students: one header row,
 * an example row and a dropdown for gender. It has no class column: the
 * class is chosen when the file is uploaded.
 */
class StudentImportTemplate
{
    /**
     * Rows below the header that carry the dropdown and column formats.
     */
    public const int FILLABLE_ROWS = 1000;

    public const array HEADERS = ['Full name', 'Date of birth', 'Gender', 'Guardian name', 'Guardian phone', 'Place of birth'];

    public const array GENDERS = ['Girl', 'Boy'];

    public function build(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $students = $spreadsheet->getActiveSheet()->setTitle('Students');
        $lastRow = static::FILLABLE_ROWS + 1;

        $students->fromArray(static::HEADERS);
        $students->fromArray(['Tabi Nkwain Grace', '2010-03-14', 'Girl', 'Tabi Nkwain', '+237 670 14 52 08', 'Bamenda'], null, 'A2');
        $students->getStyle('A1:F1')->getFont()->setBold(true);
        $students->freezePane('A2');
        $students->getStyle("B2:B{$lastRow}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $students->getStyle("E2:E{$lastRow}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);

        foreach (range('A', 'F') as $column) {
            $students->getColumnDimension($column)->setWidth($column === 'A' ? 28 : 18);
        }

        $this->dropdown($students, "C2:C{$lastRow}", '"'.implode(',', static::GENDERS).'"', 'Choose Girl or Boy.');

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
