<?php

namespace App\Http;

use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * A blank workbook a teacher fills in to start a scheme of work from
 * their own topic breakdown: Topic, Sub-topic and Periods.
 */
class SchemeImportTemplate
{
    public const array HEADERS = ['Topic', 'Sub-topic', 'Periods'];

    public function build(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet()->setTitle('Scheme of work');

        $sheet->fromArray(static::HEADERS);
        $sheet->fromArray(['Measurement and units', 'SI units', 2], null, 'A2');
        $sheet->getStyle('A1:C1')->getFont()->setBold(true);
        $sheet->freezePane('A2');

        $sheet->getColumnDimension('A')->setWidth(30);
        $sheet->getColumnDimension('B')->setWidth(30);
        $sheet->getColumnDimension('C')->setWidth(12);

        return $spreadsheet;
    }
}
