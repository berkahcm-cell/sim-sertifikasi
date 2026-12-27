<?php

namespace App\Support\Import;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class TemplateWriter
{
    /**
     * @param  list<string>  $headers
     * @param  list<list<string|int|float|null>>  $sampleRows
     */
    public function xlsx(array $headers, array $sampleRows = []): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        foreach ($headers as $index => $header) {
            $column = $this->columnLetter($index + 1);
            $sheet->setCellValueExplicit($column.'1', $header, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->getStyle($column.'1')->getFont()->setBold(true);
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        foreach ($sampleRows as $rowIndex => $row) {
            $excelRow = $rowIndex + 2;

            foreach (array_values($row) as $columnIndex => $value) {
                $column = $this->columnLetter($columnIndex + 1);
                $sheet->setCellValueExplicit($column.$excelRow, $value, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            }
        }

        $temp = tempnam(sys_get_temp_dir(), 'template_xlsx_');

        if ($temp === false) {
            throw new \RuntimeException('Tidak dapat membuat berkas template sementara.');
        }

        try {
            (new Xlsx($spreadsheet))->save($temp);
            $content = file_get_contents($temp);

            if ($content === false) {
                throw new \RuntimeException('Tidak dapat membaca berkas template.');
            }

            return $content;
        } finally {
            @unlink($temp);
            $spreadsheet->disconnectWorksheets();
        }
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<string|int|float|null>>  $sampleRows
     */
    public function csv(array $headers, array $sampleRows = []): string
    {
        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            throw new \RuntimeException('Tidak dapat membuat template CSV.');
        }

        fputcsv($handle, $headers);

        foreach ($sampleRows as $row) {
            fputcsv($handle, $row);
        }

        rewind($handle);
        $content = (string) stream_get_contents($handle);
        fclose($handle);

        return $content;
    }

    private function columnLetter(int $number): string
    {
        $letter = '';

        while ($number > 0) {
            $remainder = ($number - 1) % 26;
            $letter = chr(65 + $remainder).$letter;
            $number = intdiv($number - 1, 26);
        }

        return $letter;
    }
}
