<?php

namespace App\Modules\Reports\Exports;

use Illuminate\Http\Response;

/**
 * Ekspor CSV UTF-8 (dengan BOM): header pada baris pertama, nilai mentah,
 * perlindungan formula injection, baris total, dan label dokumen internal.
 */
final class CsvExporter
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function export(array $data): Response
    {
        /** @var array<string, array<string, mixed>> $columns */
        $columns = $data['columns'];
        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            throw new \RuntimeException('Tidak dapat membuat aliran CSV.');
        }

        fwrite($handle, "\xEF\xBB\xBF");

        $header = [];
        foreach ($columns as $definition) {
            $header[] = (string) ($definition['label'] ?? '');
        }
        $this->putRow($handle, $header);

        foreach ($data['rows'] as $row) {
            $cells = [];
            foreach (array_keys($columns) as $column) {
                $cells[] = $this->cell($row['raw'][$column] ?? null, $columns[$column]);
            }
            $this->putRow($handle, $cells);
        }

        $totals = (array) ($data['totals'] ?? []);
        if ($totals !== []) {
            $firstColumn = array_key_first($columns);
            $cells = [];
            foreach ($columns as $column => $definition) {
                if ($column === $firstColumn && ! array_key_exists($column, $totals)) {
                    $cells[] = 'TOTAL';
                } elseif (array_key_exists($column, $totals)) {
                    $cells[] = number_format((float) $totals[$column], 2, '.', '');
                } else {
                    $cells[] = '';
                }
            }
            $this->putRow($handle, $cells);
        }

        $this->putRow($handle, [ReportExportSupport::internalLabel()]);

        rewind($handle);
        $content = (string) stream_get_contents($handle);
        fclose($handle);

        return ReportExportSupport::response($content, $data, 'csv', 'text/csv; charset=UTF-8');
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function cell(mixed $raw, array $definition): mixed
    {
        $type = (string) ($definition['type'] ?? 'string');

        if ($raw === null || $raw === '') {
            return '';
        }

        if ($type === 'money') {
            return number_format((float) $raw, 2, '.', '');
        }

        if ($type === 'int') {
            return (int) $raw;
        }

        return ReportExportSupport::csvSafe($raw);
    }

    /**
     * @param  resource  $handle
     * @param  list<mixed>  $cells
     */
    private function putRow($handle, array $cells): void
    {
        fputcsv($handle, $cells, ',', '"', '');
    }
}
