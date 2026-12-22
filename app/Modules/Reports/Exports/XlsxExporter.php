<?php

namespace App\Modules\Reports\Exports;

use App\Modules\Reports\Support\ReportFormatter;
use Carbon\CarbonImmutable;
use Illuminate\Http\Response;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Ekspor XLSX dua lembar: `Laporan` (data, header berformat, autofilter,
 * freeze pane, total) dan `Ringkasan` (metadata, filter, jumlah baris).
 * Nilai string ditulis eksplisit agar tidak pernah menjadi formula.
 */
final class XlsxExporter
{
    public const MONEY_FORMAT = '"Rp"#,##0';

    public const DATE_FORMAT = 'dd-mm-yyyy';

    public const INT_FORMAT = '#,##0';

    /**
     * @param  array<string, mixed>  $data
     */
    public function export(array $data): Response
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator((string) ($data['generated_by'] ?? 'Sistem'))
            ->setTitle((string) ($data['catalog']['title'] ?? 'Laporan'))
            ->setSubject(ReportExportSupport::internalLabel())
            ->setDescription('Dokumen internal LSP Komsindo');

        $dataSheet = $spreadsheet->getActiveSheet();
        $dataSheet->setTitle('Laporan');
        $this->writeDataSheet($dataSheet, $data);

        $summarySheet = $spreadsheet->createSheet();
        $summarySheet->setTitle('Ringkasan');
        $this->writeSummarySheet($summarySheet, $data);

        $spreadsheet->setActiveSheetIndex(0);

        $writer = new Xlsx($spreadsheet);
        $tmp = tempnam(sys_get_temp_dir(), 'report_xlsx_');

        if ($tmp === false) {
            $spreadsheet->disconnectWorksheets();
            throw new \RuntimeException('Tidak dapat membuat berkas sementara XLSX.');
        }

        try {
            $writer->save($tmp);
            $bytes = (string) file_get_contents($tmp);
        } finally {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
            $spreadsheet->disconnectWorksheets();
        }

        return ReportExportSupport::response(
            $bytes,
            $data,
            'xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function writeDataSheet(Worksheet $sheet, array $data): void
    {
        /** @var array<string, array<string, mixed>> $columns */
        $columns = $data['columns'];
        $columnKeys = array_keys($columns);
        $lastColumnIndex = max(1, count($columnKeys));
        $lastColumn = Coordinate::stringFromColumnIndex($lastColumnIndex);

        foreach ($columnKeys as $index => $column) {
            $columnIndex = $index + 1;
            $letter = Coordinate::stringFromColumnIndex($columnIndex);
            $definition = $columns[$column];
            $label = (string) ($definition['label'] ?? $column);

            $sheet->setCellValueExplicit($letter.'1', $label, DataType::TYPE_STRING);
            $sheet->getColumnDimension($letter)->setWidth($this->columnWidth($label));
        }

        $sheet->getStyle('A1:'.$lastColumn.'1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1F4E78'],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D9E2F3']],
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);
        $sheet->freezePane('A2');

        $rowNumber = 2;
        foreach ($data['rows'] as $row) {
            foreach ($columnKeys as $index => $column) {
                $letter = Coordinate::stringFromColumnIndex($index + 1);
                $definition = $columns[$column];
                $value = $row['raw'][$column] ?? null;
                $widthSample = $this->writeCell($sheet, $letter.$rowNumber, $value, $definition);
                if ($widthSample > 0) {
                    $current = (float) $sheet->getColumnDimension($letter)->getWidth();
                    $sheet->getColumnDimension($letter)->setWidth(min(45, max($current, $widthSample + 2)));
                }
            }
            $rowNumber++;
        }

        $lastDataRow = max(1, $rowNumber - 1);
        if ($lastDataRow >= 2) {
            $sheet->getStyle('A2:'.$lastColumn.$lastDataRow)->getAlignment()
                ->setVertical(Alignment::VERTICAL_TOP);
        }

        if ($lastDataRow >= 1) {
            $sheet->setAutoFilter('A1:'.$lastColumn.$lastDataRow);
        }

        $totals = (array) ($data['totals'] ?? []);
        if ($totals !== []) {
            $firstColumn = $columnKeys[0] ?? null;
            foreach ($columnKeys as $index => $column) {
                $letter = Coordinate::stringFromColumnIndex($index + 1);
                $definition = $columns[$column];
                $cell = $letter.$rowNumber;

                if ($column === $firstColumn && ! array_key_exists($column, $totals)) {
                    $sheet->setCellValueExplicit($cell, 'TOTAL', DataType::TYPE_STRING);
                } elseif (array_key_exists($column, $totals)) {
                    $type = (string) ($definition['type'] ?? 'string');
                    if ($type === 'money') {
                        $sheet->setCellValueExplicit($cell, round((float) $totals[$column], 2), DataType::TYPE_NUMERIC);
                        $sheet->getStyle($cell)->getNumberFormat()->setFormatCode(self::MONEY_FORMAT);
                    } elseif ($type === 'int') {
                        $sheet->setCellValueExplicit($cell, (int) round((float) $totals[$column]), DataType::TYPE_NUMERIC);
                        $sheet->getStyle($cell)->getNumberFormat()->setFormatCode(self::INT_FORMAT);
                    } else {
                        $sheet->setCellValueExplicit($cell, round((float) $totals[$column], 2), DataType::TYPE_NUMERIC);
                    }
                } else {
                    $sheet->setCellValueExplicit($cell, '', DataType::TYPE_STRING);
                }
            }

            $sheet->getStyle('A'.$rowNumber.':'.$lastColumn.$rowNumber)->applyFromArray([
                'font' => ['bold' => true],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'DDEBF7'],
                ],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '1F4E78']],
                ],
            ]);
            $rowNumber++;
        }

        $sheet->setCellValueExplicit(
            'A'.$rowNumber,
            ReportExportSupport::internalLabel(),
            DataType::TYPE_STRING,
        );
        $sheet->getStyle('A'.$rowNumber)->getFont()->setBold(true)->setSize(9)->getColor()->setRGB('7F7F7F');
        if ($lastColumnIndex > 1) {
            $sheet->mergeCells('A'.$rowNumber.':'.$lastColumn.$rowNumber);
        }

        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function writeCell(
        Worksheet $sheet,
        string $coordinate,
        mixed $value,
        array $definition,
    ): float {
        if ($value === null || $value === '') {
            $sheet->setCellValueExplicit($coordinate, '', DataType::TYPE_STRING);

            return 0.0;
        }

        $type = (string) ($definition['type'] ?? 'string');
        $sample = 0.0;

        if ($type === 'date' && is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1) {
            $serial = ExcelDate::PHPToExcel(CarbonImmutable::createFromFormat('!Y-m-d', $value, ReportFormatter::timezone()));
            $sheet->setCellValueExplicit($coordinate, $serial, DataType::TYPE_NUMERIC);
            $sheet->getStyle($coordinate)->getNumberFormat()->setFormatCode(self::DATE_FORMAT);
            $sheet->getStyle($coordinate)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            return 12.0;
        }

        if ($type === 'money') {
            $sheet->setCellValueExplicit($coordinate, round((float) $value, 2), DataType::TYPE_NUMERIC);
            $sheet->getStyle($coordinate)->getNumberFormat()->setFormatCode(self::MONEY_FORMAT);
            $sheet->getStyle($coordinate)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sample = strlen(number_format((float) $value, 0, ',', '.')) + 4;
        } elseif ($type === 'int' && is_numeric($value)) {
            $sheet->setCellValueExplicit($coordinate, (int) $value, DataType::TYPE_NUMERIC);
            $sheet->getStyle($coordinate)->getNumberFormat()->setFormatCode(self::INT_FORMAT);
            $sheet->getStyle($coordinate)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sample = strlen(number_format((float) $value, 0, ',', '.'));
        } else {
            $string = ReportExportSupport::spreadsheetString($value);
            $sheet->setCellValueExplicit($coordinate, $string, DataType::TYPE_STRING);
            $sample = (float) mb_strlen($string);
        }

        return min(45.0, $sample);
    }

    private function columnWidth(string $label): float
    {
        return min(40.0, max(12.0, (float) mb_strlen($label) + 3));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function writeSummarySheet(Worksheet $sheet, array $data): void
    {
        $organization = ReportExportSupport::organization();
        $filter = $data['filter'];
        $catalog = $data['catalog'];
        $rows = [
            ['Laporan', (string) ($catalog['title'] ?? '-')],
            ['Dokumen', ReportExportSupport::internalLabel()],
            ['Organisasi', $organization['name']],
            ['Alamat', $organization['address']],
            ['Kontak', $organization['contact']],
            ['Periode', $filter->periodLabel()],
            ['Dibuat Pada', ReportFormatter::datetime($data['generated_at'] ?? ReportFormatter::now()).' ('.ReportFormatter::timezone().')'],
            ['Dibuat Oleh', (string) ($data['generated_by'] ?? '-')],
            ['Jumlah Baris', (string) (int) ($data['row_count'] ?? 0)],
            ['Batas Ekspor', (string) (int) ($data['export_max_rows'] ?? 0)],
            ['Data Terpotong', ! empty($data['truncated']) ? 'Ya' : 'Tidak'],
        ];

        if (! empty($data['truncated'])) {
            $rows[] = ['Catatan', 'Jumlah baris melebihi batas ekspor; gunakan filter yang lebih sempit untuk data lengkap.'];
        }

        $rows[] = ['', ''];
        $rows[] = ['Filter', ''];
        foreach ((array) ($data['filter_summary'] ?? []) as $item) {
            $rows[] = [(string) ($item['label'] ?? '-'), (string) ($item['value'] ?? '-')];
        }

        $rows[] = ['', ''];
        $rows[] = ['Kolom Dipilih', ''];
        foreach ((array) ($data['columns'] ?? []) as $definition) {
            $rows[] = [(string) ($definition['label'] ?? '-'), (string) ($definition['type'] ?? '')];
        }

        $totals = (array) ($data['totals'] ?? []);
        if ($totals !== []) {
            $rows[] = ['', ''];
            $rows[] = ['Total Kolom', ''];
            foreach ($totals as $column => $value) {
                $definition = $data['columns'][$column] ?? [];
                $type = (string) ($definition['type'] ?? 'string');
                $formatted = $type === 'money'
                    ? ReportFormatter::money($value).' ('.number_format((float) $value, 2, ',', '.').')'
                    : ReportFormatter::number($value);
                $rows[] = [(string) ($definition['label'] ?? $column), $formatted];
            }
        }

        $rowNumber = 1;
        foreach ($rows as $row) {
            $sheet->setCellValueExplicit('A'.$rowNumber, ReportExportSupport::spreadsheetString($row[0]), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('B'.$rowNumber, ReportExportSupport::spreadsheetString($row[1]), DataType::TYPE_STRING);
            $rowNumber++;
        }

        $sheet->getStyle('A1:B1')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('1F4E78');
        $sheet->getStyle('A2:A'.$rowNumber)->getFont()->setBold(true);
        $sheet->getColumnDimension('A')->setWidth(24);
        $sheet->getColumnDimension('B')->setWidth(72);
        $sheet->getStyle('B1:B'.$rowNumber)->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
    }
}
