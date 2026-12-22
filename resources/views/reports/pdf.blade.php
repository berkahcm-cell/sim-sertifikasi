@php
    $columnDefinitions = $columns;
    $filterSummary = (array) ($filter_summary ?? []);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $catalog['title'] }}</title>
    <style>
        @page { margin: 24mm 9mm 14mm 9mm; }
        * { box-sizing: border-box; }
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 7.2pt;
            color: #1f2937;
            margin: 0;
        }
        .kop {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #1f4e78;
            padding-bottom: 6px;
            margin-bottom: 8px;
        }
        .kop td { vertical-align: middle; padding: 0; }
        .kop .logo-cell { width: 72px; padding-right: 8px; }
        .kop .logo { max-width: 68px; max-height: 56px; }
        .kop .org-name { font-size: 12pt; font-weight: bold; color: #1f4e78; }
        .kop .org-meta { font-size: 7pt; color: #4b5563; line-height: 1.35; }
        .internal-badge {
            display: inline-block;
            border: 1px solid #1f4e78;
            color: #1f4e78;
            font-size: 6.8pt;
            font-weight: bold;
            padding: 2px 6px;
            text-transform: uppercase;
            margin-top: 3px;
        }
        .doc-title {
            font-size: 12.5pt;
            font-weight: bold;
            color: #111827;
            margin: 6px 0 2px 0;
        }
        .doc-subtitle { font-size: 7.4pt; color: #4b5563; margin-bottom: 7px; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 7px; }
        .meta-table td { padding: 2px 6px 2px 0; vertical-align: top; font-size: 7pt; }
        .meta-label { color: #6b7280; white-space: nowrap; width: 80px; }
        .meta-sep { width: 14px; }
        .filters {
            border: 1px solid #d1d5db;
            background: #f8fafc;
            padding: 5px 7px;
            margin-bottom: 7px;
            font-size: 6.9pt;
        }
        .filters .badge {
            display: inline-block;
            margin-right: 8px;
            margin-bottom: 2px;
        }
        .note-box {
            border-left: 3px solid #d97706;
            background: #fffbeb;
            padding: 4px 7px;
            margin-bottom: 7px;
            font-size: 6.8pt;
            color: #78350f;
        }
        table.data {
            width: 100%;
            border-collapse: collapse;
            table-layout: auto;
        }
        table.data thead { display: table-header-group; }
        table.data th {
            background: #1f4e78;
            color: #ffffff;
            font-weight: bold;
            font-size: 6.7pt;
            border: 0.5px solid #9fb6cc;
            padding: 3px 4px;
            text-align: left;
            vertical-align: middle;
        }
        table.data td {
            border: 0.5px solid #d1d5db;
            padding: 2.8px 4px;
            vertical-align: top;
            word-wrap: break-word;
        }
        table.data tbody tr:nth-child(even) { background: #f8fafc; }
        table.data th.num, table.data td.num { text-align: right; white-space: nowrap; }
        table.data tfoot td {
            background: #dbeafe;
            font-weight: bold;
            border-top: 1.2px solid #1f4e78;
        }
        .empty-row { text-align: center; color: #6b7280; padding: 12px 4px; }
        .truncated {
            margin-top: 6px;
            border: 1px solid #f59e0b;
            background: #fffbeb;
            padding: 4px 7px;
            font-size: 6.8pt;
            color: #92400e;
        }
        .footer-note {
            margin-top: 7px;
            font-size: 6.5pt;
            color: #6b7280;
        }
    </style>
</head>
<body>
    <table class="kop">
        <tr>
            @if (! empty($logoDataUri))
                <td class="logo-cell"><img src="{{ $logoDataUri }}" alt="Logo" class="logo"></td>
            @endif
            <td>
                <div class="org-name">{{ $organization['name'] }}</div>
                <div class="org-meta">{{ $organization['address'] }}</div>
                <div class="org-meta">{{ $organization['contact'] }}</div>
                <div class="internal-badge">{{ $internalLabel }}</div>
            </td>
        </tr>
    </table>

    <div class="doc-title">{{ $catalog['title'] }}</div>
    <div class="doc-subtitle">{{ $catalog['description'] }}</div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Periode</td>
            <td>{{ $filter->periodLabel() }}</td>
            <td class="meta-sep"></td>
            <td class="meta-label">Dibuat Pada</td>
            <td>{{ $generatedAtLabel }} ({{ config('sim_serti.reports.timezone', 'Asia/Jakarta') }})</td>
        </tr>
        <tr>
            <td class="meta-label">Dibuat Oleh</td>
            <td>{{ $generatedByLabel }}</td>
            <td class="meta-sep"></td>
            <td class="meta-label">Jumlah Baris</td>
            <td>{{ number_format((int) $row_count, 0, ',', '.') }} baris (batas {{ number_format((int) $export_max_rows, 0, ',', '.') }})</td>
        </tr>
    </table>

    <div class="filters">
        <strong>Filter:</strong>
        @forelse ($filterSummary as $item)
            <span class="badge">{{ $item['label'] }}: {{ $item['value'] }}</span>
        @empty
            <span class="badge">Tanpa filter tambahan</span>
        @endforelse
    </div>

    @if (! empty($catalog['note']))
        <div class="note-box">{{ $catalog['note'] }}</div>
    @endif

    <table class="data">
        <thead>
            <tr>
                @foreach ($columnDefinitions as $column => $definition)
                    <th class="{{ ($definition['align'] ?? null) === 'end' ? 'num' : '' }}">{{ $definition['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($columnDefinitions as $column => $definition)
                        <td class="{{ ($definition['align'] ?? null) === 'end' ? 'num' : '' }}">{{ $row['display'][$column] ?? '-' }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ max(1, count($columnDefinitions)) }}" class="empty-row">Tidak ada data pada periode, filter, dan lingkup akses ini.</td>
                </tr>
            @endforelse
        </tbody>
        @if (! empty($totals))
            <tfoot>
                <tr>
                    @foreach ($columnDefinitions as $column => $definition)
                        <td class="{{ ($definition['align'] ?? null) === 'end' ? 'num' : '' }}">
                            @if ($loop->first)
                                TOTAL
                            @elseif (array_key_exists($column, $totals))
                                @if (($definition['type'] ?? null) === 'money')
                                    {{ \App\Modules\Reports\Support\ReportFormatter::money($totals[$column]) }}
                                @else
                                    {{ \App\Modules\Reports\Support\ReportFormatter::number($totals[$column]) }}
                                @endif
                            @endif
                        </td>
                    @endforeach
                </tr>
            </tfoot>
        @endif
    </table>

    @if (! empty($truncated))
        <div class="truncated">
            Data melebihi batas ekspor {{ number_format((int) $export_max_rows, 0, ',', '.') }} baris. Gunakan filter periode/skala yang lebih sempit untuk mengekspor data lengkap.
        </div>
    @endif

    <div class="footer-note">
        {{ $internalLabel }}. NIK disamarkan; laporan internal baca-saja, bukan dokumen resmi BNSP.
    </div>

    <script type="text/php">
        if (isset($pdf)) {
            $font = $fontMetrics->getFont("DejaVu Sans", "normal");
            $pdf->page_text(24, 578, {!! json_encode($internalLabel, JSON_UNESCAPED_UNICODE) !!}, $font, 6.5, [0.35, 0.35, 0.35]);
            $pdf->page_text(700, 578, "Halaman {PAGE_NUM} dari {PAGE_COUNT}", $font, 6.5, [0.35, 0.35, 0.35]);
        }
    </script>
</body>
</html>
