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
    <title>Sertifikat {{ $certificateData['number'] ?? '' }}</title>
    <style>
        @page { margin: 16mm 14mm 16mm 14mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #111827; line-height: 1.4; }
        .frame { border: 3px double #1e3a8a; padding: 14mm 12mm; }
        .top { width: 100%; border-collapse: collapse; border-bottom: 1.5px solid #1e3a8a; padding-bottom: 6px; margin-bottom: 12px; }
        .top td { border: 0; vertical-align: top; padding: 0 0 6px 0; }
        .org-name { font-size: 15px; font-weight: bold; color: #1e3a8a; margin: 0; }
        .org-meta { font-size: 8.5px; color: #4b5563; margin: 2px 0 0 0; }
        .draft { border: 1px solid #b45309; color: #b45309; padding: 2px 6px; font-weight: bold; font-size: 8px; letter-spacing: 1px; }
        .title { text-align: center; font-size: 18px; font-weight: bold; color: #1e3a8a; letter-spacing: 2px; margin: 0 0 3px 0; }
        .subtitle { text-align: center; font-size: 9px; color: #374151; margin: 0 0 12px 0; }
        .number { text-align: center; font-family: DejaVu Sans Mono, monospace; font-weight: bold; font-size: 11px; margin-bottom: 14px; }
        .holder-label { text-align: center; font-size: 8px; color: #6b7280; letter-spacing: 1.5px; text-transform: uppercase; }
        .holder-name { text-align: center; font-size: 19px; font-weight: bold; margin: 2px 0 3px 0; }
        .holder-meta { text-align: center; font-size: 8.5px; color: #4b5563; margin-bottom: 14px; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.meta td { border: 1px solid #d1d5db; padding: 4px 6px; vertical-align: top; font-size: 9px; }
        table.meta td.key { width: 20%; background: #f3f4f6; font-weight: bold; }
        .bottom { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .bottom td { border: 0; vertical-align: bottom; padding: 0; }
        .qr { text-align: center; font-size: 8px; color: #4b5563; width: 38%; }
        .qr img { width: 24mm; height: 24mm; }
        .verify-url { font-family: DejaVu Sans Mono, monospace; font-size: 7px; word-break: break-all; }
        .signature { border-top: 1px solid #111827; padding-top: 3px; width: 60mm; font-size: 9px; margin-top: 36px; }
        .note { border: 1px dashed #9ca3af; padding: 6px; font-size: 8px; color: #4b5563; margin-top: 10px; }
    </style>
</head>
<body>
    <div class="frame">
        <table class="top">
            <tr>
                <td style="width: 68%;">
                    <div class="org-name">{{ $organization['name'] ?? 'LSP Komsindo' }}</div>
                    <div class="org-meta">{{ $organization['address'] ?? '-' }}</div>
                    <div class="org-meta">
                        {{ $organization['contact'] ?? '-' }}@if (! empty($organization['website'])) &middot; {{ $organization['website'] }}@endif
                    </div>
                </td>
                <td style="width: 32%; text-align: right;">
                    <span class="draft">{{ $label }}</span>
                    <div class="org-meta" style="margin-top: 4px;">Template {{ $templateData['code'] ?? 'DEFAULT' }} v{{ $templateData['version'] ?? '1.0' }}</div>
                    <div class="org-meta">Snapshot {{ $snapshot['version'] ?? '1.0' }}</div>
                </td>
            </tr>
        </table>

        <div class="title">SERTIFIKAT KOMPETENSI</div>
        <div class="subtitle">Sertifikat digital kompetensi &middot; dokumen dibekukan dari snapshot penerbitan</div>
        <div class="number">{{ $certificateData['number'] ?? '' }}</div>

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
                <td class="key">Diterbitkan Oleh</td>
                <td>{{ $issuanceData['issued_by'] ?? '-' }}</td>
                <td class="key">Tempat/Tgl Keputusan</td>
                <td>{{ $decisionData['decided_at'] ?? '-' }} WIB</td>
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

        <table class="bottom">
            <tr>
                <td style="width: 30%;">
                    <div style="font-size: 9px;"><strong>Pemegang Sertifikat</strong></div>
                    <div class="signature">{{ $holder['name'] ?? '-' }}</div>
                </td>
                <td style="width: 32%;"></td>
                <td class="qr">
                    <img src="{{ $qrDataUri }}" alt="QR Code verifikasi">
                    <div>Pindai untuk verifikasi publik</div>
                    <div class="verify-url">{{ $certificateData['verification_url'] ?? '' }}</div>
                </td>
            </tr>
        </table>

        <div class="note">
            Dokumen dibentuk dari snapshot data sertifikat yang dibekukan saat penerbitan dan dikunci dengan hash SHA-256.
            Verifikasi keaslian hanya melalui halaman verifikasi publik resmi. Template resmi LSP/BNSP belum tersedia
            sehingga tampilan ini berlabel {{ $label }}.
        </div>
    </div>
</body>
</html>
