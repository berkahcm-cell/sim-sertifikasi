@php
    $orientation = ($orientation ?? 'portrait') === 'landscape' ? 'landscape' : 'portrait';
    $maxWidth = $orientation === 'landscape' ? '277mm' : '194mm';
    $content = $content ?? [];
    $activity = $content['activity'] ?? [];
    $participants = $content['participants'] ?? [];
    $assessors = $content['assessors'] ?? [];
    $results = $content['results'] ?? [];
    $completedResults = $content['completed_results'] ?? [];
    $decisions = $content['decisions'] ?? [];
    $certificates = $content['certificates'] ?? [];
    $documentation = $content['documentation'] ?? [];
    $signatories = $signatories ?? [];
    $documentType = $content['document_type'] ?? '';
    $manualRows = $content['manual_rows'] ?? [];
    $isDraft = (bool) ($isDraft ?? true);
    $documentNumber = $documentNumber ?? null;
    $documentVersion = $documentVersion ?? 1;
    $documentStatus = $documentStatus ?? null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ $title ?? 'Dokumen Fisik' }} &middot; {{ $internalLabel ?? 'DOKUMEN INTERNAL LSP KOMSINDO' }}</title>
    <style>
        @page { size: A4 {{ $orientation }}; margin: 14mm 12mm 18mm 12mm; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 0; background: #eceff3; color: #111827; font-family: "DejaVu Sans", Arial, Helvetica, sans-serif; font-size: 10.5px; line-height: 1.4; }
        .toolbar { position: sticky; top: 0; z-index: 10; background: #1e3a8a; color: #fff; padding: 8px 14px; display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: space-between; }
        .toolbar .title { font-weight: 700; font-size: 12px; }
        .toolbar a, .toolbar button { border: 1px solid rgba(255,255,255,.55); background: transparent; color: #fff; padding: 5px 10px; border-radius: 4px; font-size: 10.5px; text-decoration: none; cursor: pointer; }
        .toolbar a:hover, .toolbar button:hover { background: rgba(255,255,255,.15); }
        .sheet { width: {{ $maxWidth }}; max-width: 100%; margin: 14px auto; background: #fff; padding: 16mm 13mm; box-shadow: 0 2px 12px rgba(0,0,0,.12); }
        .internal-bar { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 6px; border: 1px solid #111827; padding: 4px 7px; margin-bottom: 10px; font-size: 8.5px; font-weight: 700; letter-spacing: .4px; text-transform: uppercase; }
        .kop { display: table; width: 100%; border-bottom: 2px solid #111827; padding-bottom: 8px; margin-bottom: 10px; }
        .kop-logo, .kop-text { display: table-cell; vertical-align: middle; }
        .kop-logo { width: 72px; padding-right: 10px; }
        .kop-logo img { max-width: 68px; max-height: 68px; }
        .kop-org { font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: .3px; }
        .kop-address { font-size: 9px; color: #374151; margin-top: 2px; }
        .doc-heading { margin: 10px 0 4px; text-align: center; }
        .doc-heading h1 { margin: 0; font-size: 14px; letter-spacing: .4px; text-transform: uppercase; text-decoration: underline; }
        .doc-heading .subtitle { margin-top: 3px; font-size: 9.5px; color: #374151; }
        .badge-row { display: flex; flex-wrap: wrap; justify-content: center; gap: 6px; margin: 7px 0 10px; }
        .badge { display: inline-block; border: 1.5px solid #b91c1c; color: #b91c1c; background: #fef2f2; padding: 2px 8px; font-size: 9px; font-weight: 700; letter-spacing: .6px; text-transform: uppercase; }
        .badge.final { border-color: #15803d; color: #15803d; background: #f0fdf4; }
        .badge.neutral { border-color: #374151; color: #374151; background: #f9fafb; }
        .meta { font-size: 9px; color: #374151; margin-bottom: 10px; }
        .section { margin: 11px 0 8px; }
        .section-title { font-size: 10.5px; font-weight: 700; margin: 0 0 4px; padding: 3px 0; border-bottom: 1px solid #9ca3af; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 8px; font-size: 9px; }
        table.data th, table.data td { border: 1px solid #6b7280; padding: 3px 5px; vertical-align: top; text-align: left; word-break: break-word; }
        table.data th { background: #f3f4f6; font-weight: 700; }
        table.data thead { display: table-header-group; }
        table.data tr { page-break-inside: avoid; }
        table.kv td:first-child { width: 28%; background: #f9fafb; font-weight: 700; }
        .empty { color: #6b7280; font-style: italic; font-size: 9.5px; }
        .paragraph { font-size: 9.5px; margin: 0 0 8px; white-space: pre-line; }
        .signature-table { width: 100%; border-collapse: collapse; margin-top: 14px; page-break-inside: avoid; }
        .signature-table td { width: 50%; border: 0; padding: 0 8px; vertical-align: top; text-align: center; font-size: 9.5px; }
        .signature-label { font-weight: 700; margin-bottom: 2px; }
        .signature-space { height: 58px; display: flex; align-items: flex-end; justify-content: center; }
        .signature-name { border-top: 1px solid #111827; padding-top: 3px; min-width: 150px; display: inline-block; }
        .doc-footer { margin-top: 14px; padding-top: 6px; border-top: 1px solid #9ca3af; font-size: 8.5px; color: #374151; }
        .draft-note { margin-top: 8px; border: 1px dashed #b91c1c; color: #991b1b; padding: 5px 7px; font-size: 8.5px; }
        .page-break { page-break-before: always; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none !important; }
            .sheet { width: auto; max-width: none; margin: 0; padding: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div class="title">{{ $title ?? 'Dokumen Fisik' }}</div>
        <div>
            @if (isset($document) && $document)
                <a href="{{ route('admin.physical-admin.documents.show', $document->id) }}">Kembali</a>
            @elseif (! empty($backUrl))
                <a href="{{ $backUrl }}">Kembali</a>
            @endif
            <button type="button" onclick="window.print()">Cetak / Simpan PDF Browser</button>
        </div>
    </div>

    <div class="sheet">
        <div class="internal-bar">
            <span>{{ $internalLabel }}</span>
            <span>Bukan dokumen resmi BNSP</span>
        </div>

        <div class="kop">
            @if (! empty($logoUrl))
                <div class="kop-logo"><img src="{{ $logoUrl }}" alt="Logo LSP"></div>
            @endif
            <div class="kop-text">
                <div class="kop-org">{{ $organizationName }}</div>
                <div class="kop-address">{{ $organizationAddress }}</div>
                @if (! empty($organizationContact))
                    <div class="kop-address">{{ $organizationContact }}</div>
                @endif
            </div>
        </div>

        <div class="doc-heading">
            <h1>{{ $content['document_title'] ?? $title ?? 'Dokumen Administrasi dan Pelaporan Fisik' }}</h1>
            <div class="subtitle">{{ $organizationName }} &middot; Dokumen internal LSP KOMSINDO</div>
        </div>

        <div class="badge-row">
            @if ($isDraft)
                <span class="badge">{{ $draftLabel ?? 'DRAFT' }} &middot; Belum Final</span>
                <span class="badge neutral">Status: {{ $documentStatus ?: 'draft' }}</span>
            @else
                <span class="badge final">FINAL</span>
                <span class="badge neutral">Status: {{ $documentStatus ?: 'final' }}</span>
            @endif
            <span class="badge neutral">Nomor: {{ $documentNumber ?: 'Belum bernomor' }}</span>
            <span class="badge neutral">Versi: {{ $documentVersion }}</span>
        </div>

        <div class="meta">
            Dicetak/dipratinjau: {{ $generatedAt->format('d-m-Y H:i') }} {{ config('sim_serti.physical_admin.timezone', 'Asia/Jakarta') }}
            @if (! empty($content['correction_note']))
                &middot; Koreksi: {{ $content['correction_note'] }}
            @endif
        </div>

        @if ($isDraft && $documentType === 'berita_acara_pelaksanaan')
            <div class="draft-note">
                Dokumen ini masih berstatus draft. Berita Acara Pelaksanaan belum boleh menyatakan asesmen telah dilaksanakan sebelum jadwal berstatus selesai dan data pelaksanaan terverifikasi.
            </div>
        @endif

        @if (! empty($content['statement']))
            <p class="paragraph">{{ $content['statement'] }}</p>
        @endif

        <div class="section">
            <div class="section-title">A. Identitas Kegiatan</div>
            <table class="data kv">
                <tr><td>Nomor Kegiatan</td><td>{{ $activity['schedule_number'] ?? '-' }}</td></tr>
                <tr><td>Judul Kegiatan</td><td>{{ $activity['title'] ?? '-' }}</td></tr>
                <tr><td>Skema / Versi</td><td>{{ $activity['scheme']['name'] ?? '-' }} @if (! empty($activity['scheme']['version'])) (v{{ $activity['scheme']['version'] }}) @endif</td></tr>
                <tr><td>Hari / Tanggal</td><td>{{ $activity['assessment_date'] ?? '-' }}</td></tr>
                <tr><td>Waktu</td><td>{{ $activity['start_time'] ?? '-' }} s.d. {{ $activity['end_time'] ?? '-' }}</td></tr>
                <tr><td>Tempat / TUK</td><td>{{ $activity['tuk']['name'] ?? '-' }} @if (! empty($activity['location'])) &middot; {{ $activity['location'] }} @endif @if (! empty($activity['room'])) &middot; {{ $activity['room'] }} @endif</td></tr>
                <tr><td>Mitra</td><td>{{ $activity['mitra']['name'] ?? '-' }}</td></tr>
                <tr><td>Status Kegiatan</td><td>{{ $activity['status_label'] ?? ($activity['status'] ?? '-') }}</td></tr>
            </table>
        </div>

        @if (in_array($documentType, ['keputusan_pelaksanaan'], true))
            <div class="section">
                <div class="section-title">B. Keputusan Pelaksanaan</div>
                <table class="data">
                    <thead><tr><th>No</th><th>Nama Peserta</th><th>No. Peserta</th><th>No. Registrasi</th></tr></thead>
                    <tbody>
                        @forelse ($participants as $i => $p)
                            <tr><td>{{ $i + 1 }}</td><td>{{ $p['name'] ?? '-' }}</td><td>{{ $p['applicant_number'] ?? '-' }}</td><td>{{ $p['registration_number'] ?? '-' }}</td></tr>
                        @empty
                            <tr><td colspan="4" class="empty">Belum ada peserta tercatat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @elseif (in_array($documentType, ['daftar_hadir_asesi'], true))
            <div class="section">
                <div class="section-title">B. Daftar Hadir Asesi</div>
                <table class="data">
                    <thead><tr><th>No</th><th>Nama Asesi</th><th>No. Peserta</th><th>No. Registrasi</th><th>Tanda Tangan</th></tr></thead>
                    <tbody>
                        @forelse ($participants as $i => $p)
                            <tr><td>{{ $i + 1 }}</td><td>{{ $p['name'] ?? '-' }}</td><td>{{ $p['applicant_number'] ?? '-' }}</td><td>{{ $p['registration_number'] ?? '-' }}</td><td style="height:22px"></td></tr>
                        @empty
                            <tr><td colspan="5" class="empty">Belum ada peserta tercatat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="empty">Area tanda tangan diisi basah secara manual; daftar hadir tidak menggantikan bukti kehadiran elektronik bila ada.</div>
            </div>
        @elseif (in_array($documentType, ['daftar_hadir_asesor'], true))
            <div class="section">
                <div class="section-title">B. Daftar Hadir Asesor</div>
                <table class="data">
                    <thead><tr><th>No</th><th>Nama Asesor</th><th>No. Registrasi</th><th>Peran</th><th>Tanda Tangan</th></tr></thead>
                    <tbody>
                        @forelse ($assessors as $i => $a)
                            <tr><td>{{ $i + 1 }}</td><td>{{ $a['name'] ?? '-' }}</td><td>{{ $a['registration_number'] ?? '-' }}</td><td>{{ $a['role_label'] ?? '-' }}</td><td style="height:22px"></td></tr>
                        @empty
                            <tr><td colspan="5" class="empty">Belum ada penugasan asesor yang sah.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @elseif (in_array($documentType, ['daftar_hadir_penyelenggara'], true))
            <div class="section">
                <div class="section-title">B. Daftar Hadir Penyelenggara</div>
                <table class="data">
                    <thead><tr><th>No</th><th>Nama Penyelenggara</th><th>Peran</th><th>Tanda Tangan</th></tr></thead>
                    <tbody>
                        <tr><td>1</td><td>{{ $activity['organizer']['name'] ?? '(diisi manual)' }}</td><td>Penyelenggara LSP</td><td style="height:22px"></td></tr>
                        @forelse ($manualRows as $i => $row)
                            <tr><td>{{ $i + 2 }}</td><td>{{ $row }}</td><td>Penyelenggara</td><td style="height:22px"></td></tr>
                        @empty
                        @endforelse
                    </tbody>
                </table>
            </div>
        @elseif (in_array($documentType, ['surat_tugas_asesor'], true))
            <div class="section">
                <div class="section-title">B. Penugasan Asesor</div>
                <table class="data">
                    <thead><tr><th>No</th><th>Nama Asesor</th><th>No. Registrasi</th><th>Peran</th><th>Status Penugasan</th></tr></thead>
                    <tbody>
                        @forelse ($assessors as $i => $a)
                            <tr><td>{{ $i + 1 }}</td><td>{{ $a['name'] ?? '-' }}</td><td>{{ $a['registration_number'] ?? '-' }}</td><td>{{ $a['role_label'] ?? '-' }}</td><td>{{ $a['status_label'] ?? '-' }}</td></tr>
                        @empty
                            <tr><td colspan="5" class="empty">Belum ada penugasan asesor yang sah; surat tugas belum dapat difinalisasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @elseif (in_array($documentType, ['surat_keterangan_tuk'], true))
            <div class="section">
                <div class="section-title">B. Keterangan Penggunaan TUK</div>
                <table class="data kv">
                    <tr><td>Nama TUK</td><td>{{ $activity['tuk']['name'] ?? '-' }}</td></tr>
                    <tr><td>Kode TUK</td><td>{{ $activity['tuk']['code'] ?? '-' }}</td></tr>
                    <tr><td>Alamat</td><td>{{ $activity['tuk']['address'] ?? '-' }}{{ ! empty($activity['tuk']['city']) ? ', '.$activity['tuk']['city'] : '' }}{{ ! empty($activity['tuk']['province']) ? ', '.$activity['tuk']['province'] : '' }}</td></tr>
                    <tr><td>Kegiatan Sertifikasi</td><td>{{ $activity['schedule_number'] ?? '-' }} &middot; {{ $activity['scheme']['name'] ?? '-' }} &middot; {{ $activity['assessment_date'] ?? '-' }}</td></tr>
                </table>
                <div class="empty">Surat keterangan ini merupakan dokumen internal LSP KOMSINDO dan bukan lisensi, sertifikat, atau pengakuan resmi BNSP.</div>
            </div>
        @elseif (in_array($documentType, ['berita_acara_pelaksanaan'], true))
            <div class="section">
                <div class="section-title">B. Pelaksanaan Asesmen</div>
                <table class="data kv">
                    <tr><td>Jadwal Selesai</td><td>{{ ! empty($content['verification']['schedule_completed']) ? 'Ya' : 'Belum' }}</td></tr>
                    <tr><td>Data Pelaksanaan Terverifikasi</td><td>{{ ! empty($content['verification']['execution_data_verified']) ? 'Ya' : 'Belum' }}</td></tr>
                    <tr><td>Jumlah Peserta</td><td>{{ count($participants) }}</td></tr>
                    <tr><td>Jumlah Asesor Bertugas</td><td>{{ count($assessors) }}</td></tr>
                    <tr><td>Catatan Pelaksanaan</td><td>{{ $content['notes'] ?? '-' }}</td></tr>
                </table>
                @if ($isDraft)
                    <div class="empty">Draft sebelum pelaksanaan selesai tidak menyatakan asesmen telah dilaksanakan.</div>
                @endif
            </div>
        @elseif (in_array($documentType, ['berita_acara_verifikasi'], true))
            <div class="section">
                <div class="section-title">B. Verifikasi Kelengkapan Administrasi</div>
                <table class="data">
                    <thead><tr><th>No</th><th>Nama Peserta</th><th>Status Hasil</th><th>Rekomendasi Asesor (tidak diubah)</th><th>Keputusan Sertifikasi (tidak diubah)</th></tr></thead>
                    <tbody>
                        @forelse ($results as $i => $r)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>{{ $r['applicant_name'] ?? '-' }}</td>
                                <td>{{ $r['result_status_label'] ?? '-' }}</td>
                                <td>{{ $r['recommendation_label'] ?? '-' }}</td>
                                <td>
                                    @php $dec = collect($decisions)->firstWhere('registration_id', $r['registration_id'] ?? null); @endphp
                                    {{ $dec['decision_status_label'] ?? '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="empty">Belum ada data hasil untuk diverifikasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="empty">Berita acara ini hanya memverifikasi kelengkapan administrasi dan tidak mengubah rekomendasi Kompeten/Belum Kompeten maupun keputusan sertifikasi.</div>
            </div>
        @elseif (in_array($documentType, ['rekap_hasil_asesmen'], true))
            <div class="section">
                <div class="section-title">B. Rekap Hasil Asesmen (hanya hasil selesai/direview)</div>
                <table class="data">
                    <thead><tr><th>No</th><th>No. Hasil</th><th>Nama Peserta</th><th>Asesor</th><th>Status Hasil</th><th>Rekomendasi Asesor</th><th>Hasil</th></tr></thead>
                    <tbody>
                        @forelse ($completedResults as $i => $r)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>{{ $r['result_number'] ?? '-' }}</td>
                                <td>{{ $r['applicant_name'] ?? '-' }}</td>
                                <td>{{ $r['assessor_name'] ?? '-' }}</td>
                                <td>{{ $r['result_status_label'] ?? '-' }}</td>
                                <td>{{ $r['recommendation_label'] ?? '-' }}</td>
                                <td>{{ $r['result_label'] ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="empty">Belum ada hasil asesmen berstatus selesai/direview.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="empty">Nilai Kompeten/Belum Kompeten diambil dari modul hasil asesmen, bukan dihitung dari persentase.</div>
            </div>
        @elseif (in_array($documentType, ['rekap_keputusan_sertifikasi'], true))
            <div class="section">
                <div class="section-title">B. Rekap Keputusan Sertifikasi</div>
                <table class="data">
                    <thead><tr><th>No</th><th>Nama Peserta</th><th>Rekomendasi Asesor</th><th>Keputusan Sertifikasi</th><th>Berlaku</th><th>Nomor Sertifikat</th><th>Status Sertifikat</th></tr></thead>
                    <tbody>
                        @forelse ($decisions as $i => $d)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>{{ $d['applicant_name'] ?? '-' }}</td>
                                <td>{{ $d['assessor_recommendation_label'] ?? '-' }}</td>
                                <td>{{ $d['decision_status_label'] ?? '-' }} @if (! $d['is_counted_final']) <span class="empty">(belum final/dihitung)</span> @endif</td>
                                <td>{{ ($d['is_current'] ?? false) ? 'Ya' : 'Tidak' }}</td>
                                <td>{{ $d['certificate']['certificate_number'] ?? '-' }}</td>
                                <td>{{ $d['certificate']['status_label'] ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="empty">Belum ada keputusan sertifikasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="empty">Rekomendasi asesor, keputusan sertifikasi final, dan penerbitan sertifikat ditampilkan terpisah. Hanya keputusan final berlaku yang dihitung.</div>
                @if (! empty($content['final_decisions']))
                    <div class="paragraph"><strong>Jumlah keputusan final yang dihitung: {{ count($content['final_decisions']) }}</strong> dari {{ count($decisions) }} baris keputusan.</div>
                @endif
            </div>
        @elseif (in_array($documentType, ['daftar_kelengkapan_administrasi'], true))
            <div class="section">
                <div class="section-title">B. Daftar Kelengkapan Administrasi</div>
                <table class="data">
                    <thead><tr><th>No</th><th>Butir Pemeriksaan</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($manualRows as $i => $row)
                            <tr><td>{{ $i + 1 }}</td><td>{{ $row }}</td><td>Diperiksa manual</td></tr>
                        @empty
                            <tr><td colspan="3" class="empty">Butir checklist belum diisi. Kelola melalui menu Checklist Kelengkapan Laporan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @else
            @if (! empty($participants))
                <div class="section">
                    <div class="section-title">B. Peserta</div>
                    <table class="data">
                        <thead><tr><th>No</th><th>Nama</th><th>No. Peserta</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach ($participants as $i => $p)
                                <tr><td>{{ $i + 1 }}</td><td>{{ $p['name'] ?? '-' }}</td><td>{{ $p['applicant_number'] ?? '-' }}</td><td>{{ $p['status_label'] ?? '-' }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endif

        @if (! empty($manualRows) && $documentType !== 'daftar_kelengkapan_administrasi' && $documentType !== 'daftar_hadir_penyelenggara')
            <div class="section">
                <div class="section-title">C. Catatan / Baris Manual</div>
                <table class="data">
                    <thead><tr><th>No</th><th>Keterangan</th></tr></thead>
                    <tbody>
                        @foreach ($manualRows as $i => $row)
                            <tr><td>{{ $i + 1 }}</td><td>{{ $row }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if (! empty($content['notes']))
            <div class="section">
                <div class="section-title">Catatan</div>
                <p class="paragraph">{{ $content['notes'] }}</p>
            </div>
        @endif

        @if (in_array($documentType, ['rekap_keputusan_sertifikasi', 'daftar_sertifikat_terbit'], true) && ! empty($certificates))
            <div class="section">
                <div class="section-title">Lampiran: Daftar Sertifikat Terbit</div>
                <table class="data">
                    <thead><tr><th>No</th><th>Nomor Sertifikat</th><th>Nama</th><th>Skema</th><th>Terbit</th><th>Berlaku s.d.</th></tr></thead>
                    <tbody>
                        @foreach ($certificates as $i => $c)
                            <tr><td>{{ $i + 1 }}</td><td>{{ $c['certificate_number'] ?? '-' }}</td><td>{{ $c['applicant_name'] ?? '-' }}</td><td>{{ $c['scheme_name'] ?? '-' }}</td><td>{{ $c['issued_at'] ?? '-' }}</td><td>{{ $c['valid_until'] ?? '-' }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if (! empty($documentation))
            <div class="section">
                <div class="section-title">Lampiran: Dokumentasi Kegiatan</div>
                <table class="data">
                    <thead><tr><th>No</th><th>Nama Berkas</th><th>Kategori</th><th>Ukuran</th></tr></thead>
                    <tbody>
                        @foreach ($documentation as $i => $doc)
                            <tr><td>{{ $i + 1 }}</td><td>{{ $doc['original_name'] ?? '-' }}</td><td>{{ $doc['category'] ?? '-' }}</td><td>{{ number_format((int) ($doc['size'] ?? 0), 0, ',', '.') }} byte</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @php $signerChunks = array_chunk($signatories, 2); @endphp
        @forelse ($signerChunks as $chunk)
            <table class="signature-table">
                <tr>
                    @foreach ($chunk as $signer)
                        <td>
                            <div class="signature-label">{{ $signer['role_label'] ?? 'Penandatangan' }}</div>
                            <div>{{ $signer['position'] ?? '' }}</div>
                            <div>{{ $signer['organization'] ?? '' }}</div>
                            <div class="signature-space"></div>
                            <div class="signature-name">{{ $signer['name'] ?: '(Nama & tanda tangan basah manual)' }}</div>
                            @if (! empty($signer['authorization_note']))
                                <div class="small" style="font-size:8px;color:#4b5563;margin-top:2px;">{{ $signer['authorization_note'] }}</div>
                            @endif
                        </td>
                    @endforeach
                    @if (count($chunk) === 1)
                        <td></td>
                    @endif
                </tr>
            </table>
        @empty
        @endforelse

        <div class="doc-footer">
            Dokumen ini dihasilkan oleh SIM-SERTI KOMSINDO sebagai dokumen administrasi internal LSP KOMSINDO. Tanda tangan dilakukan basah secara manual, bukan tanda tangan elektronik tersertifikasi.
        </div>
    </div>
</body>
</html>
