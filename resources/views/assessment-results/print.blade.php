@php
    $execution = $result->execution;
    $registration = $result->registration;
    $applicant = $registration?->applicant ?? $execution?->applicant;
    $label = config('sim_serti.assessment_result_pdf_label', 'DRAFT INTERNAL');
    $templateVersion = config('sim_serti.assessment_result_pdf_template_version', '1.0');
    $detailsByUnit = $result->details
        ->sortBy([
            fn ($a, $b) => ($a->unit?->sort_order ?? 0) <=> ($b->unit?->sort_order ?? 0),
            fn ($a, $b) => ($a->element?->sort_order ?? 0) <=> ($b->element?->sort_order ?? 0),
            fn ($a, $b) => ($a->performanceCriterion?->sort_order ?? 0) <=> ($b->performanceCriterion?->sort_order ?? 0),
        ])
        ->groupBy('competency_unit_id');
    $methods = [
        'observation' => 'Observasi', 'interview' => 'Wawancara', 'written_test' => 'Tes Tertulis',
        'practical_test' => 'Tes Praktik', 'portfolio' => 'Portofolio', 'demonstration' => 'Demonstrasi', 'other' => 'Lainnya',
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Hasil Asesmen {{ $result->result_number }}</title>
    <style>
        @page { margin: 18mm 14mm 20mm 14mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #111; line-height: 1.35; }
        .muted { color: #555; }
        .center { text-align: center; }
        .right { text-align: right; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th, td { border: 1px solid #555; padding: 4px 5px; vertical-align: top; }
        th { background: #eee; font-weight: bold; text-align: left; }
        .header { border-bottom: 2px solid #111; padding-bottom: 6px; margin-bottom: 10px; }
        .header h1 { font-size: 14px; margin: 0; }
        .header h2 { font-size: 11px; margin: 2px 0 0; font-weight: normal; }
        .draft { border: 2px solid #b00; color: #b00; padding: 4px 8px; font-weight: bold; font-size: 11px; display: inline-block; letter-spacing: 1px; }
        .section-title { font-weight: bold; font-size: 11px; margin: 12px 0 5px; }
        .kv td:first-child { width: 24%; background: #f7f7f7; font-weight: bold; }
        .small { font-size: 9px; }
        .signature td { height: 55px; border: 0; }
        .signature-line { border-top: 1px solid #111; width: 70%; margin-top: 40px; padding-top: 3px; }
        .avoid-break { page-break-inside: avoid; }
    </style>
</head>
<body>
    <div class="header">
        <table style="border: 0; margin: 0;">
            <tr>
                <td style="border: 0; width: 70%;">
                    <h1>LAPORAN HASIL ASESMEN</h1>
                    <h2>{{ config('sim_serti.organization', 'LSP Komsindo') }} &middot; SIM-SERTI KOMSINDO</h2>
                </td>
                <td style="border: 0; width: 30%; text-align: right;">
                    <span class="draft">{{ $label }}</span>
                    <div class="small muted">Template internal v{{ $templateVersion }}<br>Bukan formulir resmi BNSP</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="kv">
        <tr><td>Nomor Laporan</td><td>{{ $result->result_number ?? '-' }}</td><td>Nomor Pelaksanaan</td><td>{{ $execution?->execution_number ?? '-' }}</td></tr>
        <tr><td>Nomor Pendaftaran</td><td>{{ $registration?->registration_number ?? '-' }}</td><td>Tanggal Asesmen</td><td>{{ $execution?->schedule?->assessment_date?->format('d-m-Y') ?? '-' }}</td></tr>
        <tr><td>Nama Asesi</td><td>{{ $applicant?->name ?? '-' }}</td><td>NIK</td><td>{{ $applicant?->nik ? substr($applicant->nik, 0, 4).'****'.substr($applicant->nik, -2) : '-' }}</td></tr>
        <tr><td>Skema Sertifikasi</td><td>{{ $result->scheme?->name ?? '-' }}</td><td>Versi Skema</td><td>{{ $result->schemeVersion?->version ?? $registration?->schemeVersion?->version ?? '-' }}</td></tr>
        <tr><td>TUK</td><td>{{ $execution?->schedule?->tuk?->name ?? $registration?->tuk?->name ?? '-' }}</td><td>Mitra</td><td>{{ $execution?->schedule?->mitra?->name ?? $registration?->mitra?->name ?? '-' }}</td></tr>
        <tr><td>Asesor Utama</td><td>{{ $result->leadAssessor?->user?->name ?? $result->leadAssessor?->name ?? '-' }}</td><td>Versi Laporan</td><td>{{ $result->version_number }}</td></tr>
        <tr><td>Status Laporan</td><td>{{ $result->result_status?->label() ?? '-' }}</td><td>Rekomendasi Asesor</td><td>{{ $result->assessor_recommendation?->label() ?? '-' }}</td></tr>
        <tr><td>Tanggal Cetak</td><td>{{ $printedAt->format('d-m-Y H:i') }} WIB</td><td>Hash Dokumen</td><td class="small" style="word-break: break-all;">{{ $result->document_hash ?: 'Belum tersedia' }}</td></tr>
    </table>

    <div class="section-title">A. Hasil Penilaian per Kriteria Unjuk Kerja</div>
    @forelse ($detailsByUnit as $details)
        @php($unit = $details->first()?->unit)
        <div class="avoid-break">
            <table>
                <thead>
                    <tr>
                        <th style="width: 4%;">No.</th>
                        <th style="width: 12%;">Kode KUK</th>
                        <th style="width: 36%;">Kriteria Unjuk Kerja</th>
                        <th style="width: 9%;">Hasil</th>
                        <th style="width: 20%;">Justifikasi</th>
                        <th style="width: 19%;">Bukti / Metode</th>
                    </tr>
                    <tr>
                        <th colspan="6" style="background: #ddd;">{{ $unit?->code }} &middot; {{ $unit?->title }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($details as $detail)
                        <tr>
                            <td class="center">{{ $loop->iteration }}</td>
                            <td>{{ $detail->performanceCriterion?->code ?? '-' }}</td>
                            <td>{{ $detail->performanceCriterion?->description ?? '-' }}</td>
                            <td class="center">{{ $detail->result?->shortLabel() ?? '-' }}</td>
                            <td>{{ $detail->justification ?: '-' }}</td>
                            <td class="small">
                                <div>{{ $methods[$detail->assessment_method] ?? ($detail->assessment_method ?: '-') }}</div>
                                @if ($detail->evidence_summary)
                                    <div class="muted">{{ $detail->evidence_summary }}</div>
                                @endif
                                @foreach ($detail->evidences as $link)
                                    <div>{{ $link->evidence?->evidence_number ?? 'Bukti' }} - {{ $link->evidence?->title ?? '-' }}</div>
                                @endforeach
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @empty
        <p class="muted">Belum ada penilaian KUK.</p>
    @endforelse

    <div class="section-title">B. Ringkasan Hasil dan Rekomendasi Asesor</div>
    <table>
        <tr><td style="width: 24%; background: #f7f7f7; font-weight: bold;">Ringkasan Hasil</td><td>{{ $result->summary ?: '-' }}</td></tr>
        <tr><td style="background: #f7f7f7; font-weight: bold;">Justifikasi Profesional</td><td>{{ $result->recommendation_notes ?: '-' }}</td></tr>
        <tr><td style="background: #f7f7f7; font-weight: bold;">Catatan Khusus</td><td>{{ $result->special_notes ?: '-' }}</td></tr>
        <tr><td style="background: #f7f7f7; font-weight: bold;">Rekomendasi</td><td><strong>{{ $result->assessor_recommendation?->label() ?? '-' }}</strong></td></tr>
    </table>

    <p class="small muted">Rekomendasi asesor pada dokumen ini bukan keputusan sertifikasi final. Keputusan sertifikasi dan penerbitan sertifikat dilakukan pada tahap terpisah sesuai SOP LSP. Dokumen ini dibuat sebagai template internal dan tidak mengklaim format resmi BNSP.</p>

    <table class="signature" style="margin-top: 18px;">
        <tr>
            <td style="width: 50%; text-align: center;">
                <div>Asesor Penanggung Jawab</div>
                <div class="signature-line" style="margin-left: auto; margin-right: auto;">{{ $result->leadAssessor?->user?->name ?? $result->leadAssessor?->name ?? '................................' }}</div>
            </td>
            <td style="width: 50%; text-align: center;">
                <div>Pemeriksa Administratif</div>
                <div class="signature-line" style="margin-left: auto; margin-right: auto;">................................</div>
            </td>
        </tr>
    </table>
    <p class="small muted center">Dokumen dicetak dari SIM-SERTI KOMSINDO pada {{ $printedAt->format('d-m-Y H:i') }} WIB. Tanda tangan tidak dipalsukan; kolom tanda tangan diisi sesuai mekanisme resmi LSP.</p>
</body>
</html>
