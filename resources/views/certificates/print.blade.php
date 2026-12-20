@php
    $organization = $snapshot['organization'] ?? [];
    $certificateData = $snapshot['certificate'] ?? [];
    $holder = $snapshot['holder'] ?? [];
    $schemeData = $snapshot['scheme'] ?? [];
    $registrationData = $snapshot['registration'] ?? [];
    $decisionData = $snapshot['decision'] ?? [];
    $mitraData = $snapshot['mitra'] ?? [];
    $tukData = $snapshot['tuk'] ?? [];
    $templateData = $snapshot['template'] ?? [];
    $issuanceData = $snapshot['issuance'] ?? [];
    $label = (string) ($templateData['label'] ?? 'DRAFT TEMPLATE');
    $isReplacement = ! empty($issuanceData['replacement_of_certificate_id']);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cetak Sertifikat {{ $certificateData['number'] ?? $certificate->certificate_number }}</title>
    <style>
        @page { size: A4 portrait; margin: 14mm; }
        * { box-sizing: border-box; }
        body { font-family: "Segoe UI", Arial, sans-serif; font-size: 12px; color: #111827; line-height: 1.45; margin: 0; background: #f3f4f6; }
        .sheet { background: #fff; max-width: 210mm; min-height: 280mm; margin: 16px auto; padding: 18mm; border: 8px double #1e3a8a; position: relative; }
        .draft { display: inline-block; border: 1px solid #b45309; color: #b45309; padding: 2px 8px; font-weight: 700; letter-spacing: .06em; font-size: 10px; border-radius: 3px; }
        .org-name { font-size: 17px; font-weight: 800; color: #1e3a8a; margin: 0; }
        .org-meta { font-size: 10px; color: #4b5563; margin: 2px 0 0; }
        .top { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; border-bottom: 2px solid #1e3a8a; padding-bottom: 10px; margin-bottom: 16px; }
        .title { font-size: 20px; font-weight: 800; letter-spacing: .04em; color: #1e3a8a; text-align: center; margin: 0 0 4px; }
        .subtitle { text-align: center; color: #374151; margin: 0 0 18px; font-size: 11px; }
        .number { text-align: center; font-family: Consolas, monospace; font-weight: 700; font-size: 13px; margin-bottom: 18px; }
        .holder-label { text-align: center; font-size: 10px; text-transform: uppercase; letter-spacing: .12em; color: #6b7280; }
        .holder-name { text-align: center; font-size: 22px; font-weight: 800; margin: 2px 0 4px; }
        .holder-meta { text-align: center; font-size: 10px; color: #4b5563; margin-bottom: 18px; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.meta td { border: 1px solid #d1d5db; padding: 5px 7px; vertical-align: top; font-size: 10.5px; }
        table.meta td.key { width: 22%; background: #f3f4f6; font-weight: 700; }
        .bottom { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; margin-top: 18px; }
        .qr { text-align: center; font-size: 9px; color: #4b5563; }
        .qr img { width: 28mm; height: 28mm; display: block; margin: 0 auto 4px; }
        .verify-url { font-family: Consolas, monospace; font-size: 8.5px; word-break: break-all; max-width: 70mm; }
        .issuer { font-size: 10.5px; }
        .status { font-weight: 700; }
        .note { border: 1px dashed #9ca3af; padding: 8px; font-size: 9.5px; color: #4b5563; margin-top: 14px; }
        .no-print { max-width: 210mm; margin: 12px auto 0; }
        @media print {
            body { background: #fff; }
            .sheet { margin: 0; border: 0; max-width: none; min-height: 0; padding: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="sheet">
        <div class="top">
            <div>
                <h1 class="org-name">{{ $organization['name'] ?? 'LSP Komsindo' }}</h1>
                <p class="org-meta">{{ $organization['address'] ?? '-' }}</p>
                <p class="org-meta">
                    {{ $organization['contact'] ?? '-' }}@if (! empty($organization['website'])) &middot; {{ $organization['website'] }}@endif
                </p>
            </div>
            <div style="text-align: right;">
                <span class="draft">{{ $label }}</span>
                <div class="org-meta" style="margin-top: 5px;">Template {{ $templateData['code'] ?? 'DEFAULT' }} v{{ $templateData['version'] ?? '1.0' }}</div>
                <div class="org-meta">Snapshot {{ $snapshot['version'] ?? '1.0' }}</div>
            </div>
        </div>

        <h2 class="title">SERTIFIKAT KOMPETENSI</h2>
        <p class="subtitle">Sertifikat digital kompetensi &middot; dicetak dari snapshot data yang dibekukan saat penerbitan</p>
        <div class="number">{{ $certificateData['number'] ?? $certificate->certificate_number }}</div>

        <div class="holder-label">Diberikan kepada</div>
        <div class="holder-name">{{ $holder['name'] ?? '-' }}</div>
        <div class="holder-meta">
            NIK: {{ $holder['nik'] ?? '-' }}
            @if (! empty($holder['birth_place']) || ! empty($holder['birth_date']))
                &middot; Lahir: {{ $holder['birth_place'] ?? '-' }}, {{ $holder['birth_date'] ?? '-' }}
            @endif
            @if (! empty($holder['applicant_number']))
                &middot; No. Asesi: {{ $holder['applicant_number'] }}
            @endif
        </div>

        <table class="meta">
            <tr>
                <td class="key">Skema Sertifikasi</td>
                <td>{{ $schemeData['name'] ?? '-' }} ({{ $schemeData['code'] ?? '-' }})</td>
                <td class="key">Versi Skema</td>
                <td>{{ $schemeData['version'] ?? '-' }}</td>
            </tr>
            <tr>
                <td class="key">Nomor Pendaftaran</td>
                <td>{{ $registrationData['number'] ?? '-' }}</td>
                <td class="key">Nomor Keputusan</td>
                <td>{{ $decisionData['number'] ?? '-' }}</td>
            </tr>
            <tr>
                <td class="key">Masa Berlaku</td>
                <td>{{ $certificateData['valid_from'] ?? '-' }} s.d. {{ $certificateData['valid_until'] ?? '-' }}</td>
                <td class="key">Tanggal Terbit</td>
                <td>{{ $certificateData['issued_at'] ?? '-' }} WIB</td>
            </tr>
            <tr>
                <td class="key">Mitra</td>
                <td>{{ $mitraData['name'] ?? '-' }}</td>
                <td class="key">TUK</td>
                <td>{{ $tukData['name'] ?? '-' }}</td>
            </tr>
            <tr>
                <td class="key">Status Berlaku</td>
                <td class="status">{{ $effectiveStatus?->label() ?? '-' }}</td>
                <td class="key">Diterbitkan Oleh</td>
                <td>{{ $issuanceData['issued_by'] ?? '-' }}</td>
            </tr>
            @if ($isReplacement)
                <tr>
                    <td class="key">Sertifikat Pengganti</td>
                    <td colspan="3">
                        Menggantikan sertifikat {{ $issuanceData['replacement_of_number'] ?? ('#'.($issuanceData['replacement_of_certificate_id'] ?? '-')) }}
                    </td>
                </tr>
            @endif
        </table>

        <div class="bottom">
            <div class="issuer">
                <div><strong>Pemegang Sertifikat</strong></div>
                <div style="margin-top: 42px; border-top: 1px solid #111827; padding-top: 3px; min-width: 60mm;">{{ $holder['name'] ?? '-' }}</div>
            </div>
            <div class="qr">
                <img src="{{ $qrDataUri }}" alt="QR Code verifikasi sertifikat {{ $certificateData['number'] ?? '' }}">
                <div>Pindai untuk verifikasi publik</div>
                <div class="verify-url">{{ $certificateData['verification_url'] ?? '' }}</div>
            </div>
        </div>

        <div class="note">
            Dokumen ini dibentuk dari snapshot data sertifikat dan tidak berubah ketika data master diperbarui.
            Verifikasi keaslian hanya melalui halaman verifikasi publik resmi menggunakan QR Code atau nomor sertifikat.
            Template resmi LSP/BNSP belum tersedia sehingga tampilan ini berlabel {{ $label }}.
        </div>
    </div>
</body>
</html>
