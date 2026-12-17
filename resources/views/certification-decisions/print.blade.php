@php
    $registration = $decision->registration;
    $applicant = $registration?->applicant ?? $decision->applicant;
    $label = $label ?? config('sim_serti.certification_decision_pdf_label', 'DRAFT INTERNAL');
    $templateVersion = $templateVersion ?? config('sim_serti.certification_decision_pdf_template_version', '1.0');
    $result = $decision->assessmentResult;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Keputusan Sertifikasi {{ $decision->decision_number ?? '-' }}</title>
    <style>
        @page { margin: 18mm 14mm 20mm 14mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #111; line-height: 1.35; }
        .muted { color: #555; }
        .center { text-align: center; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th, td { border: 1px solid #555; padding: 4px 5px; vertical-align: top; }
        th { background: #eee; font-weight: bold; text-align: left; }
        .header { border-bottom: 2px solid #111; padding-bottom: 6px; margin-bottom: 10px; }
        .header h1 { font-size: 14px; margin: 0; }
        .header h2 { font-size: 11px; margin: 2px 0 0; font-weight: normal; }
        .draft { border: 2px solid #b00; color: #b00; padding: 4px 8px; font-weight: bold; font-size: 11px; display: inline-block; letter-spacing: 1px; }
        .section-title { font-weight: bold; font-size: 11px; margin: 12px 0 5px; }
        .kv td:first-child { width: 24%; background: #f7f7f7; font-weight: bold; }
        .kv td:nth-child(3) { width: 24%; background: #f7f7f7; font-weight: bold; }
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
                    <h1>KEPUTUSAN SERTIFIKASI KOMPETENSI</h1>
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
        <tr>
            <td>Nomor Keputusan</td><td class="font-monospace">{{ $decision->decision_number ?? '-' }}</td>
            <td>Versi</td><td>{{ $decision->version_number }} ({{ $decision->is_current ? 'Aktif' : 'Riwayat' }})</td>
        </tr>
        <tr>
            <td>Status Keputusan</td><td><strong>{{ $decision->decision_status?->label() ?? '-' }}</strong></td>
            <td>Status Warisan</td><td>{{ $decision->status?->label() ?? '-' }}</td>
        </tr>
        <tr>
            <td>Nomor Pendaftaran</td><td>{{ $registration?->registration_number ?? '-' }}</td>
            <td>Nomor Laporan Hasil</td><td>{{ $result?->result_number ?? '-' }}</td>
        </tr>
        <tr>
            <td>Nama Asesi</td><td>{{ $applicant?->name ?? '-' }}</td>
            <td>NIK</td><td>{{ $applicant?->nik ? substr($applicant->nik, 0, 4).'****'.substr($applicant->nik, -2) : '-' }}</td>
        </tr>
        <tr>
            <td>Skema Sertifikasi</td><td>{{ $decision->scheme?->name ?? $registration?->scheme?->name ?? '-' }}</td>
            <td>Versi Skema</td><td>{{ $decision->schemeVersion?->version ?? $registration?->schemeVersion?->version ?? '-' }}</td>
        </tr>
        <tr>
            <td>TUK</td><td>{{ $decision->tuk?->name ?? $registration?->tuk?->name ?? '-' }}</td>
            <td>Mitra</td><td>{{ $decision->mitra?->name ?? $registration?->mitra?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td>Rekomendasi Asesor</td><td>{{ $decision->assessor_recommendation?->label() ?? $result?->assessor_recommendation?->label() ?? '-' }}</td>
            <td>Hasil Asesmen K/BK</td><td>{{ $result?->result_status?->label() ?? '-' }}</td>
        </tr>
        <tr>
            <td>Pengambil Keputusan</td><td>{{ $decision->decider?->name ?? '-' }}</td>
            <td>Ditugaskan Kepada</td><td>{{ $decision->assignedDecider?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td>Tanggal Keputusan</td><td>{{ $decision->decided_at?->format('d-m-Y H:i') ?? '-' }} WIB</td>
            <td>Penyetuju Independen</td><td>{{ $decision->approver?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td>Tanggal Berlaku</td><td>{{ $decision->effective_date?->format('d-m-Y') ?? '-' }}</td>
            <td>Tanggal Kedaluwarsa</td><td>{{ $decision->expiry_date?->format('d-m-Y') ?? '-' }}</td>
        </tr>
        <tr>
            <td>Tanggal Cetak</td><td>{{ $printedAt->format('d-m-Y H:i') }} WIB</td>
            <td>Hash Dokumen</td><td class="small" style="word-break: break-all;">{{ $decision->document_hash ?: 'Belum tersedia' }}</td>
        </tr>
        @if ($decision->supersedes)
            <tr>
                <td>Koreksi Dari</td><td>{{ $decision->supersedes->decision_number }} (v{{ $decision->supersedes->version_number }})</td>
                <td>Digantikan Oleh</td><td>{{ $decision->supersededBy?->decision_number ?? '-' }}</td>
            </tr>
        @endif
    </table>

    <div class="section-title">A. Dasar Pertimbangan Keputusan</div>
    <table>
        <tr>
            <td style="width: 24%; background: #f7f7f7; font-weight: bold;">Ringkasan Hasil Asesmen</td>
            <td>{{ $result?->summary ?: '-' }}</td>
        </tr>
        <tr>
            <td style="background: #f7f7f7; font-weight: bold;">Rekomendasi Asesor (terpisah)</td>
            <td>{{ $decision->assessor_recommendation?->label() ?? '-' }} &mdash; rekomendasi asesor tidak otomatis menjadi keputusan sertifikasi.</td>
        </tr>
        <tr>
            <td style="background: #f7f7f7; font-weight: bold;">Alasan Keputusan</td>
            <td>{{ $decision->decision_reason ?: '-' }}</td>
        </tr>
        <tr>
            <td style="background: #f7f7f7; font-weight: bold;">Catatan Keputusan</td>
            <td>{{ $decision->decision_notes ?: '-' }}</td>
        </tr>
        <tr>
            <td style="background: #f7f7f7; font-weight: bold;">Catatan Administratif</td>
            <td>{{ $decision->notes ?: '-' }}</td>
        </tr>
    </table>

    <div class="section-title">B. Pernyataan Keputusan</div>
    <table>
        <tr>
            <td style="width: 24%; background: #f7f7f7; font-weight: bold;">Keputusan</td>
            <td>
                <strong>{{ $decision->decision_status?->label() ?? '-' }}</strong>
                @if ($decision->isFinal())
                    <span class="small muted">(final; isi keputusan tidak dapat diubah langsung)</span>
                @else
                    <span class="small muted">(belum final)</span>
                @endif
            </td>
        </tr>
        <tr>
            <td style="background: #f7f7f7; font-weight: bold;">Penerbitan Sertifikat</td>
            <td>Keputusan ini bukan sertifikat. Penerbitan sertifikat merupakan proses terpisah pada modul berikutnya dan membutuhkan keputusan kompeten yang aktif.</td>
        </tr>
    </table>

    <p class="small muted">
        Dokumen ini dibuat sebagai template internal berlabel {{ $label }} dan bukan formulir resmi BNSP.
        Template resmi LSP/BNSP belum tersedia sehingga tidak ada klaim format resmi. Dokumen dicetak dari
        SIM-SERTI KOMSINDO pada {{ $printedAt->format('d-m-Y H:i') }} WIB.
    </p>

    <table class="signature avoid-break" style="margin-top: 18px;">
        <tr>
            <td style="width: 50%; text-align: center;">
                <div>Pengambil Keputusan</div>
                <div class="signature-line" style="margin-left: auto; margin-right: auto;">{{ $decision->decider?->name ?? '................................' }}</div>
            </td>
            <td style="width: 50%; text-align: center;">
                <div>Penyetuju Independen</div>
                <div class="signature-line" style="margin-left: auto; margin-right: auto;">{{ $decision->approver?->name ?? '................................' }}</div>
            </td>
        </tr>
    </table>
    <p class="small muted center">
        Tanda tangan tidak dipalsukan; kolom tanda tangan diisi sesuai mekanisme resmi LSP.
        Label {{ $label }} wajib dipertahankan pada setiap cetakan sampai template resmi tersedia.
    </p>
</body>
</html>
