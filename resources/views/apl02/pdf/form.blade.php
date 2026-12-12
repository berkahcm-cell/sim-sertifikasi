<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>APL-02 {{ $form->displayNumber() }}</title>
    <style>
        @page { margin: 26px 30px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #111; line-height: 1.4; }
        h1 { font-size: 14px; margin: 0; text-align: center; }
        h2 { font-size: 11px; margin: 14px 0 5px; border-bottom: 1px solid #333; padding-bottom: 3px; }
        .muted { color: #555; }
        .center { text-align: center; }
        .small { font-size: 9px; }
        table { width: 100%; border-collapse: collapse; }
        table.meta td { padding: 3px 4px; vertical-align: top; }
        table.data { margin-top: 4px; }
        table.data th, table.data td { border: 1px solid #bbb; padding: 3px 4px; vertical-align: top; }
        table.data th { background: #eee; font-size: 9px; text-align: left; }
        .header { border-bottom: 2px solid #1e3a8a; padding-bottom: 10px; margin-bottom: 12px; }
        .badge { display: inline-block; border: 1px solid #666; padding: 1px 6px; font-size: 9px; }
        .statement { border: 1px solid #999; padding: 8px; margin-top: 6px; }
        .signature { margin-top: 30px; }
        .signature td { width: 50%; text-align: center; padding-top: 38px; }
        .unit { margin-top: 10px; font-weight: bold; }
        .element { margin-top: 5px; font-weight: bold; font-size: 9px; }
    </style>
</head>
<body>
    <div class="header center">
        <div style="font-size: 13px; font-weight: bold;">{{ $organization }}</div>
        <div class="muted small">Sistem Informasi Manajemen Sertifikasi Kompetensi</div>
        <h1 style="margin-top: 10px;">FORMULIR ASESMEN MANDIRI</h1>
        <div class="small">APL-02</div>
    </div>

    <table class="meta">
        <tr>
            <td style="width: 50%;"><span class="muted">Nomor Formulir:</span> <strong>{{ $snapshot['form']['number'] ?? $form->displayNumber() }}</strong></td>
            <td style="width: 50%;"><span class="muted">Nomor Pendaftaran:</span> <strong>{{ $snapshot['registration']['number'] ?? '-' }}</strong></td>
        </tr>
        <tr>
            <td><span class="muted">Nama Asesi:</span> {{ $snapshot['applicant']['name'] ?? '-' }}</td>
            <td><span class="muted">NIK (disamarkan):</span> {{ $snapshot['applicant']['nik_masked'] ?? '-' }}</td>
        </tr>
        <tr>
            <td><span class="muted">Skema:</span> {{ $snapshot['registration']['scheme'] ?? '-' }} ({{ $snapshot['registration']['scheme_code'] ?? '-' }})</td>
            <td><span class="muted">Versi Skema / Formulir:</span> {{ $snapshot['registration']['scheme_version'] ?? '-' }} / {{ $snapshot['form']['version'] ?? $form->form_version }}</td>
        </tr>
        <tr>
            <td><span class="muted">Mitra:</span> {{ $snapshot['registration']['mitra'] ?? '-' }}</td>
            <td><span class="muted">TUK:</span> {{ $snapshot['registration']['tuk'] ?? '-' }}</td>
        </tr>
        <tr>
            <td><span class="muted">Tanggal Pengajuan:</span> {{ isset($snapshot['submitted_at']) ? \Illuminate\Support\Carbon::parse($snapshot['submitted_at'])->timezone(config('app.timezone'))->format('d-m-Y H:i') : '-' }} WIB</td>
            <td><span class="muted">Tanggal Cetak:</span> {{ now()->format('d-m-Y H:i') }} WIB</td>
        </tr>
    </table>

    <div class="statement small">
        <strong>Keterangan:</strong> Formulir ini merupakan hasil <strong>asesmen mandiri Asesi</strong>.
        Pilihan K (Kompeten) / BK (Belum Kompeten) pada formulir ini bukan keputusan kompetensi final.
        Penetapan hasil kompetensi dilakukan melalui proses asesmen oleh Asesor yang berwenang.
    </div>

    @forelse (($snapshot['units'] ?? []) as $unit)
        <div class="unit">{{ $unit['code'] ?? '' }} &mdash; {{ $unit['title'] ?? '' }}</div>
        @if (! empty($unit['description']))
            <div class="small muted">{{ $unit['description'] }}</div>
        @endif

        @foreach (($unit['elements'] ?? []) as $element)
            <div class="element">{{ $element['code'] ?? '' }} &mdash; {{ $element['title'] ?? '' }}</div>
            <table class="data">
                <thead>
                    <tr>
                        <th style="width: 8%;">KUK</th>
                        <th style="width: 33%;">Kriteria Unjuk Kerja</th>
                        <th style="width: 8%;">K/BK</th>
                        <th style="width: 28%;">Keterangan Bukti / Pengalaman</th>
                        <th style="width: 23%;">Dokumen Pendukung</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach (($element['criteria'] ?? []) as $criterion)
                        <tr>
                            <td>{{ $criterion['code'] ?? '' }}</td>
                            <td>{{ $criterion['description'] ?? '' }}</td>
                            <td class="center">
                                <strong>{{ $criterion['self_assessment'] ?? '-' }}</strong>
                                @if (! empty($criterion['self_assessment_label']))
                                    <div class="small muted">{{ $criterion['self_assessment_label'] }}</div>
                                @endif
                            </td>
                            <td>
                                @if (! empty($criterion['evidence_description']))
                                    <div>{{ $criterion['evidence_description'] }}</div>
                                @endif
                                @if (! empty($criterion['experience_reference']))
                                    <div class="muted">Pengalaman: {{ $criterion['experience_reference'] }}</div>
                                @endif
                                @if (! empty($criterion['applicant_notes']))
                                    <div class="muted">Catatan: {{ $criterion['applicant_notes'] }}</div>
                                @endif
                            </td>
                            <td>
                                @forelse (($criterion['evidences'] ?? []) as $evidence)
                                    <div>{{ $evidence['original_name'] ?? '-' }}</div>
                                @empty
                                    <span class="muted">-</span>
                                @endforelse
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endforeach
    @empty
        <p class="muted small">Data unit kompetensi tidak tersedia pada snapshot.</p>
    @endforelse

    <h2>Pernyataan Asesi</h2>
    <div class="statement small">{{ $snapshot['statement']['text'] ?? '' }}</div>
    <p class="small muted">
        Disetujui pada {{ isset($snapshot['submitted_at']) ? \Illuminate\Support\Carbon::parse($snapshot['submitted_at'])->timezone(config('app.timezone'))->format('d-m-Y H:i') : '-' }} WIB
        oleh {{ $snapshot['applicant']['name'] ?? '-' }}. Versi pernyataan: {{ $snapshot['statement']['version'] ?? '-' }}.
    </p>
    <p class="small muted">
        Pernyataan ini bukan tanda tangan elektronik tersertifikasi dan bukan keputusan kompetensi final.
        Dokumen ini dihasilkan dari snapshot data yang benar-benar diajukan.
    </p>

    <table class="signature">
        <tr>
            <td>
                Asesi<br>
                <span class="muted small">({{ $snapshot['applicant']['name'] ?? '-' }})</span>
            </td>
            <td>
                Admin LSP<br>
                <span class="muted small">({{ $form->reviewer?->name ?? '................................' }})</span>
            </td>
        </tr>
    </table>
</body>
</html>
