<?php

namespace App\Reports;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExcelExporter
{
    private const MONEY_FORMAT = '#,##0 "FCFA"';

    private const HEADER_COLOR = 'FF1B4965';

    public function export(Report $report, array $data): string
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator(config('hotel.name'))
            ->setTitle($report::title().' — '.$report->periodLabel());

        $summary = $spreadsheet->getActiveSheet();
        $summary->setTitle('Synthèse');
        $summary->setCellValue('A1', config('hotel.name').' — '.$report::title());
        $summary->setCellValue('A2', $report->periodLabel());
        $summary->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $row = 4;
        foreach ($data['summary'] as $label => $value) {
            $summary->setCellValue("A{$row}", $label);
            $summary->setCellValue("B{$row}", $value);
            $summary->getStyle("A{$row}")->getFont()->setBold(true);
            $row++;
        }
        $summary->getColumnDimension('A')->setAutoSize(true);
        $summary->getColumnDimension('B')->setAutoSize(true);

        foreach ($data['tables'] as $table) {
            $this->addTableSheet($spreadsheet->createSheet(), $table);
        }

        $spreadsheet->setActiveSheetIndex(0);

        $base = tempnam(sys_get_temp_dir(), 'report');
        $path = $base.'.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        @unlink($base);

        return $path;
    }

    /**
     * Names, messages and cancellation reasons come from public forms. A text starting with = + - @ would be
     * read by Excel as a formula (HYPERLINK, DDE...): store those cells explicitly as plain strings.
     *
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function neutraliseFormulas(Worksheet $sheet, array $rows): void
    {
        foreach (array_values($rows) as $rowIndex => $row) {
            foreach (array_values($row) as $columnIndex => $value) {
                if (is_string($value) && preg_match('/^[=+\-@\t\r]/', $value)) {
                    $sheet->setCellValueExplicit([$columnIndex + 1, $rowIndex + 2], $value, DataType::TYPE_STRING);
                }
            }
        }
    }

    private function addTableSheet(Worksheet $sheet, array $table): void
    {
        // Sheet titles are limited to 31 chars and cannot contain some characters.
        $sheet->setTitle(mb_substr(str_replace(['/', '\\', '?', '*', '[', ']', ':'], ' ', $table['title']), 0, 31));

        $sheet->fromArray($table['headings'], null, 'A1');
        $lastColumn = Coordinate::stringFromColumnIndex(count($table['headings']));

        $header = $sheet->getStyle("A1:{$lastColumn}1");
        $header->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $header->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::HEADER_COLOR);

        if ($table['rows'] !== []) {
            $sheet->fromArray($table['rows'], null, 'A2', true);
            $this->neutraliseFormulas($sheet, $table['rows']);
        }

        $lastRow = max(2, count($table['rows']) + 1);
        foreach ($table['headings'] as $index => $heading) {
            $column = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->getColumnDimension($column)->setAutoSize(true);

            if (str_ends_with($heading, '(FCFA)')) {
                $sheet->getStyle("{$column}2:{$column}{$lastRow}")->getNumberFormat()->setFormatCode(self::MONEY_FORMAT);
            }
        }

        $sheet->freezePane('A2');
        $sheet->setAutoFilter("A1:{$lastColumn}".max(1, count($table['rows']) + 1));
    }
}
