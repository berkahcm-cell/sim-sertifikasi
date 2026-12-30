@php
    $package = $package ?? null;
    $items = $items ?? [];
    $isDraft = (bool) ($isDraft ?? true);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Paket Laporan Fisik &middot; {{ $internalLabel ?? 'DOKUMEN INTERNAL LSP KOMSINDO' }}</title>
    <style>
        @page { size: A4 portrait; margin: 14mm 12mm 18mm 12mm; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 0; background: #eceff3; color: #111827; font-family: "DejaVu Sans", Arial, Helvetica, sans-serif; font-size: 10px; line-height: 1.4; }
        .toolbar { position: sticky; top: 0; z-index: 10; background: #1e3a8a; color: #fff; padding: 8px 14px; display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: space-between; }
        .toolbar .title { font-weight: 700; font-size: 12px; }
        .toolbar a, .toolbar button { border: 1px solid rgba(255,255,255,.55); background: transparent; color: #fff; padding: 5px 10px; border-radius: 4px; font-size: 10.5px; text-decoration: none; cursor: pointer; }
        .sheet { width: 194mm; max-width: 100%; margin: 14px auto; background: #fff; padding: 16mm 13mm; box-shadow: 0 2px 12px rgba(0,0,0,.12); }
        .internal-bar { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 6px; border: 1px solid #111827; padding: 4px 7px; margin-bottom: 10px; font-size: 8.5px; font-weight: 700; letter-spacing: .4px; text-transform: uppercase; }
        .cover { text-align: center; padding: 18mm 0 12mm; }
        .cover .org { font-size: 15px; font-weight: 700; text-transform: uppercase; }
        .cover .addr { font-size: 9px; color: #374151; margin-top: 2px; }
        .cover h1 { margin: 28mm 0 4mm; font-size: 20px; line-height: 1.35; text-transform: uppercase; }
        .cover .type { font-size: 12px; font-weight: 700; color: #1e3a8a; }
        .cover .meta { margin-top: 20mm; font-size: 10px; }
        .cover .number { margin-top: 8mm; font-size: 11px; font-weight: 700; }
        .badge { display: inline-block; border: 1.5px solid #b91c1c; color: #b91c1c; background: #fef2f2; padding: 2px 8px; font-size: 9px; font-weight: 700; letter-spacing: .6px; text-transform: uppercase; }
        .badge.final { border-color: #15803d; color: #15803d; background: #f0fdf4; }
        .section { margin: 10px 0 8px; }
        .section-title { font-size: 11px; font-weight: 700; margin: 0 0 4px; padding: 3px 0; border-bottom: 1px solid #9ca3af; text-transform: uppercase; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 7px; font-size: 9px; }
        table.data th, table.data td { border: 1px solid #6b7280; padding: 3px 5px; vertical-align: top; text-align: left; word-break: break-word; }
        table.data th { background: #f3f4f6; font-weight: 700; }
        table.data thead { display: table-header-group; }
        table.data tr { page-break-inside: avoid; }
        .empty { color: #6b7280; font-style: italic; font-size: 9px; }
        .paragraph { font-size: 9.5px; margin: 0 0 7px; white-space: pre-line; }
        .item-page { page-break-before: always; }
        .item-head { border: 1px solid #111827; padding: 6px 8px; margin-bottom: 8px; }
        .item-head .title { font-size: 13px; font-weight: 700; text-transform: uppercase; text-align: center; }
        .item-head .meta { font-size: 8.5px; color: #374151; text-align: center; margin-top: 3px; }
        .warning { border: 1px solid #b45309; background: #fffbeb; color: #92400e; padding: 5px 7px; font-size: 9px; margin-bottom: 8px; }
        .signature-table { width: 100%; border-collapse: collapse; margin-top: 12px; page-break-inside: avoid; }
        .signature-table td { width: 50%; border: 0; padding: 0 8px; vertical-align: top; text-align: center; font-size: 9px; }
        .signature-label { font-weight: 700; }
        .signature-space { height: 50px; }
        .signature-name { border-top: 1px solid #111827; padding-top: 3px; min-width: 140px; display: inline-block; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none !important; }
            .sheet { width: auto; max-width: none; margin: 0; padding: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div class="title">Paket Laporan Fisik {{ $package?->title }}</div>
        <div>
            @if ($package)
                <a href="{{ route('admin.physical-admin.packages.show', $package->id) }}">Kembali</a>
            @endif
            <button type="button" onclick="window.print()">Cetak / Simpan PDF Browser</button>
        </div>
    </div>

    <div class="sheet">
        <div class="internal-bar">
            <span>{{ $internalLabel }}</span>
            <span>Bukan dokumen resmi BNSP</span>
        </div>

        <div class="cover">
            @if (! empty($logoUrl))
                <div style="margin-bottom:8px;"><img src="{{ $logoUrl }}" alt="Logo LSP" style="max-width:72px;max-height:72px;"></div>
            @endif
            <div class="org">{{ $organizationName }}</div>
            <div class="addr">{{ $organizationAddress }}</div>
            @if (! empty($organizationContact))
                <div class="addr">{{ $organizationContact }}</div>
            @endif
            <h1>Paket Laporan Fisik<br>{{ $package?->title }}</h1>
            <div class="type">{{ \App\Modules\PhysicalCertificationAdministration\Support\PackageType::tryFrom((string) $package?->package_type)?->label() ?? 'Paket Administrasi Kegiatan' }}</div>
            <div style="margin-top:8mm;">
                @if ($isDraft)
                    <span class="badge">DRAFT / PRATINJAU &middot; Belum Final</span>
                @else
                    <span class="badge final">FINAL / ARSIP</span>
                @endif
            </div>
            <div class="meta">
                Kegiatan: {{ $package?->schedule?->schedule_number ?? '-' }} &middot; {{ $package?->schedule?->title ?? '-' }}<br>
                Skema: {{ $package?->scheme?->name ?? '-' }}<br>
                TUK: {{ $package?->tuk?->name ?? '-' }}<br>
                Tanggal kegiatan: {{ $package?->schedule?->assessment_date?->format('d-m-Y') ?? '-' }}
            </div>
            <div class="number">Nomor Paket: {{ $package?->package_number ?: 'Belum bernomor (diterbitkan saat finalisasi)' }}</div>
            <div class="addr" style="margin-top:6mm;">Dicetak/dipratinjau: {{ $generatedAt->format('d-m-Y H:i') }} {{ config('sim_serti.physical_admin.timezone', 'Asia/Jakarta') }}</div>
        </div>

        @if ($package && ! empty($package->warnings))
            <div class="warning">
                <strong>Peringatan kelengkapan:</strong>
                <ul style="margin:3px 0 0 14px;padding:0;">
                    @foreach ($package->warnings as $warning)
                        <li>{{ $warning }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="section" style="page-break-before: always;">
            <div class="section-title">Daftar Isi</div>
            <table class="data">
                <thead><tr><th>No</th><th>Judul Dokumen</th><th>Nomor</th><th>Versi</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($items as $i => $item)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>{{ $item['title'] }}</td>
                            <td>{{ $item['documentNumber'] ?? '-' }}</td>
                            <td>{{ $item['documentVersion'] ?? '-' }}</td>
                            <td>{{ $item['documentStatus'] ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">Belum ada dokumen final yang disertakan dalam paket ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="empty">Dokumen draft, belum disetujui, atau dibatalkan tidak dimasukkan ke paket final. Peringatan di atas ditampilkan secara eksplisit.</div>
        </div>

        @foreach ($items as $index => $item)
            @php
                $content = $item['content'] ?? [];
                $activity = $content['activity'] ?? [];
                $docType = $content['document_type'] ?? (string) ($item['type']?->value ?? '');
            @endphp
            <div class="item-page">
                <div class="internal-bar">
                    <span>{{ $internalLabel }}</span>
                    <span>Bagian {{ $index + 1 }} dari {{ count($items) }}</span>
                </div>
                <div class="item-head">
                    <div class="title">{{ $item['title'] }}</div>
                    <div class="meta">
                        Nomor: {{ $item['documentNumber'] ?: '-' }} &middot; Versi: {{ $item['documentVersion'] }} &middot; Status: {{ $item['documentStatus'] }}
                    </div>
                </div>
                @if (! empty($content['statement']))
                    <p class="paragraph">{{ $content['statement'] }}</p>
                @endif
                <div class="section">
                    <div class="section-title">Identitas Kegiatan</div>
                    <table class="data">
                        <tr><th style="width:28%">Nomor / Judul</th><td>{{ $activity['schedule_number'] ?? '-' }} &middot; {{ $activity['title'] ?? '-' }}</td></tr>
                        <tr><th>Skema / TUK</th><td>{{ $activity['scheme']['name'] ?? '-' }} &middot; {{ $activity['tuk']['name'] ?? '-' }}</td></tr>
                        <tr><th>Tanggal / Status</th><td>{{ $activity['assessment_date'] ?? '-' }} &middot; {{ $activity['status_label'] ?? '-' }}</td></tr>
                    </table>
                </div>

                @if (in_array($docType, ['daftar_hadir_asesi', 'keputusan_pelaksanaan'], true))
                    <div class="section">
                        <div class="section-title">Peserta</div>
                        <table class="data">
                            <thead><tr><th>No</th><th>Nama</th><th>No. Peserta</th><th>No. Registrasi</th></tr></thead>
                            <tbody>
                                @forelse (($content['participants'] ?? []) as $i => $p)
                                    <tr><td>{{ $i + 1 }}</td><td>{{ $p['name'] ?? '-' }}</td><td>{{ $p['applicant_number'] ?? '-' }}</td><td>{{ $p['registration_number'] ?? '-' }}</td></tr>
                                @empty
                                    <tr><td colspan="4" class="empty">Tidak ada peserta.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @endif

                @if (in_array($docType, ['daftar_hadir_asesor', 'surat_tugas_asesor'], true))
                    <div class="section">
                        <div class="section-title">Asesor</div>
                        <table class="data">
                            <thead><tr><th>No</th><th>Nama</th><th>No. Registrasi</th><th>Peran</th></tr></thead>
                            <tbody>
                                @forelse (($content['assessors'] ?? []) as $i => $a)
                                    <tr><td>{{ $i + 1 }}</td><td>{{ $a['name'] ?? '-' }}</td><td>{{ $a['registration_number'] ?? '-' }}</td><td>{{ $a['role_label'] ?? '-' }}</td></tr>
                                @empty
                                    <tr><td colspan="4" class="empty">Tidak ada penugasan asesor sah.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @endif

                @if ($docType === 'rekap_hasil_asesmen')
                    <div class="section">
                        <div class="section-title">Rekap Hasil Asesmen (selesai/direview)</div>
                        <table class="data">
                            <thead><tr><th>No</th><th>No. Hasil</th><th>Nama</th><th>Status</th><th>Rekomendasi</th><th>Hasil</th></tr></thead>
                            <tbody>
                                @forelse (($content['completed_results'] ?? []) as $i => $r)
                                    <tr><td>{{ $i + 1 }}</td><td>{{ $r['result_number'] ?? '-' }}</td><td>{{ $r['applicant_name'] ?? '-' }}</td><td>{{ $r['result_status_label'] ?? '-' }}</td><td>{{ $r['recommendation_label'] ?? '-' }}</td><td>{{ $r['result_label'] ?? '-' }}</td></tr>
                                @empty
                                    <tr><td colspan="6" class="empty">Belum ada hasil selesai.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @endif

                @if ($docType === 'rekap_keputusan_sertifikasi')
                    <div class="section">
                        <div class="section-title">Rekap Keputusan Sertifikasi</div>
                        <table class="data">
                            <thead><tr><th>No</th><th>Nama</th><th>Rekomendasi</th><th>Keputusan</th><th>Sertifikat</th></tr></thead>
                            <tbody>
                                @forelse (($content['decisions'] ?? []) as $i => $d)
                                    <tr><td>{{ $i + 1 }}</td><td>{{ $d['applicant_name'] ?? '-' }}</td><td>{{ $d['assessor_recommendation_label'] ?? '-' }}</td><td>{{ $d['decision_status_label'] ?? '-' }}</td><td>{{ $d['certificate']['certificate_number'] ?? '-' }}</td></tr>
                                @empty
                                    <tr><td colspan="5" class="empty">Belum ada keputusan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @endif

                @if ($docType === 'berita_acara_pelaksanaan')
                    <div class="section">
                        <div class="section-title">Pelaksanaan</div>
                        <p class="paragraph">
                            Jadwal selesai: {{ ! empty($content['verification']['schedule_completed']) ? 'Ya' : 'Belum' }}.
                            Data pelaksanaan terverifikasi: {{ ! empty($content['verification']['execution_data_verified']) ? 'Ya' : 'Belum' }}.
                            Jumlah peserta: {{ count($content['participants'] ?? []) }}. Jumlah asesor: {{ count($content['assessors'] ?? []) }}.
                        </p>
                    </div>
                @endif

                @if ($docType === 'berita_acara_verifikasi')
                    <div class="section">
                        <div class="section-title">Verifikasi Administratif</div>
                        <p class="paragraph">Verifikasi hanya atas kelengkapan administrasi; rekomendasi asesor dan keputusan sertifikasi tidak diubah.</p>
                    </div>
                @endif

                @if ($docType === 'surat_keterangan_tuk')
                    <div class="section">
                        <div class="section-title">Penggunaan TUK</div>
                        <p class="paragraph">TUK: {{ $activity['tuk']['name'] ?? '-' }} ({{ $activity['tuk']['code'] ?? '-' }}). Dokumen internal LSP KOMSINDO, bukan lisensi resmi BNSP.</p>
                    </div>
                @endif

                @if (! empty($content['notes']))
                    <div class="section"><div class="section-title">Catatan</div><p class="paragraph">{{ $content['notes'] }}</p></div>
                @endif
                @if (! empty($content['manual_rows']))
                    <div class="section">
                        <div class="section-title">Baris Manual</div>
                        <ul style="margin:0 0 6px 16px;padding:0;font-size:9px;">
                            @foreach ($content['manual_rows'] as $row)
                                <li>{{ $row }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @php $signers = array_slice($item['signatories'] ?? [], 0, 2); @endphp
                @if (! empty($signers))
                    <table class="signature-table">
                        <tr>
                            @foreach ($signers as $signer)
                                <td>
                                    <div class="signature-label">{{ $signer['role_label'] ?? 'Penandatangan' }}</div>
                                    <div>{{ $signer['position'] ?? '' }}</div>
                                    <div class="signature-space"></div>
                                    <div class="signature-name">{{ $signer['name'] ?: '(Nama & tanda tangan basah manual)' }}</div>
                                </td>
                            @endforeach
                            @if (count($signers) === 1)
                                <td></td>
                            @endif
                        </tr>
                    </table>
                @endif
            </div>
        @endforeach

        <div class="section" style="margin-top:14px;border-top:1px solid #9ca3af;padding-top:6px;font-size:8.5px;color:#374151;">
            Paket laporan fisik internal LSP KOMSINDO. Seluruh dokumen dalam paket mengikuti snapshot final saat paket difinalisasi. Tanda tangan manual basah, bukan tanda tangan elektronik tersertifikasi.
        </div>
    </div>
</body>
</html>
