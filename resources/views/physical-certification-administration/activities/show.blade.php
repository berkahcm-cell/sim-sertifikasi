@extends('layouts.app')

@section('title', 'Pusat Dokumen Kegiatan')

@section('page-header')
    <x-page-header :title="'Pusat Dokumen Kegiatan - '.($activity->schedule_number ?: '#'.$activity->id)" :subtitle="($activity->title ?: $activity->scheme?->name).' · '.($activity->scheme?->name ?? '-').' · '.($activity->tuk?->name ?? '-')">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.physical-admin.dashboard')],
                ['label' => 'Daftar Kegiatan', 'url' => route('admin.physical-admin.activities.index')],
                ['label' => 'Pusat Dokumen Kegiatan'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.physical-admin.activities.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="alert alert-secondary small">
        <i class="bi bi-info-circle me-1"></i>
        Status kegiatan: <strong>{{ $activity->status?->label() ?? '-' }}</strong> &middot; Tanggal: <strong>{{ $activity->assessment_date?->format('d-m-Y') ?? '-' }}</strong> &middot;
        TUK: <strong>{{ $activity->tuk?->name ?? '-' }}</strong> &middot; Skema: <strong>{{ $activity->scheme?->name ?? '-' }}</strong>
        @if (! empty($data['verification']['execution_data_verified']))
            <span class="badge text-bg-success ms-2">Data pelaksanaan terverifikasi</span>
        @else
            <span class="badge text-bg-warning ms-2">Data pelaksanaan belum terverifikasi</span>
        @endif
    </div>

    <ul class="nav nav-tabs mb-3" role="tablist">
        @foreach ($tabs as $key => $label)
            <li class="nav-item" role="presentation">
                <a class="nav-link {{ $tab === $key ? 'active' : '' }}" href="{{ route('admin.physical-admin.activities.show', ['schedule' => $activity->id, 'tab' => $key]) }}">{{ $label }}</a>
            </li>
        @endforeach
    </ul>

    <div class="card sim-card">
        <div class="card-body">
            @if ($tab === 'informasi')
                <div class="row g-3">
                    <div class="col-md-6">
                        <table class="table table-sm table-borderless mb-0">
                            <tr><th class="text-muted" style="width:35%">Nomor Kegiatan</th><td>{{ $activity->schedule_number ?: '-' }}</td></tr>
                            <tr><th class="text-muted">Judul</th><td>{{ $activity->title ?: '-' }}</td></tr>
                            <tr><th class="text-muted">Skema</th><td>{{ $data['activity']['scheme']['name'] ?? '-' }} @if (! empty($data['activity']['scheme']['version'])) (v{{ $data['activity']['scheme']['version'] }}) @endif</td></tr>
                            <tr><th class="text-muted">TUK</th><td>{{ $data['activity']['tuk']['name'] ?? '-' }}</td></tr>
                            <tr><th class="text-muted">Mitra</th><td>{{ $data['activity']['mitra']['name'] ?? '-' }}</td></tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-sm table-borderless mb-0">
                            <tr><th class="text-muted" style="width:35%">Tanggal</th><td>{{ $data['activity']['assessment_date'] ?? '-' }}</td></tr>
                            <tr><th class="text-muted">Waktu</th><td>{{ $data['activity']['start_time'] ?? '-' }} s.d. {{ $data['activity']['end_time'] ?? '-' }}</td></tr>
                            <tr><th class="text-muted">Lokasi</th><td>{{ $data['activity']['location'] ?? '-' }} {{ $data['activity']['room'] ? '· '.$data['activity']['room'] : '' }}</td></tr>
                            <tr><th class="text-muted">Mode</th><td>{{ $data['activity']['mode'] ?? '-' }}</td></tr>
                            <tr><th class="text-muted">Penyelenggara</th><td>{{ $data['activity']['organizer']['name'] ?? '-' }}</td></tr>
                        </table>
                    </div>
                </div>
                @if (! empty($activity->notes))
                    <div class="mt-2"><strong>Catatan:</strong> {{ $activity->notes }}</div>
                @endif
            @elseif ($tab === 'peserta')
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead class="table-light"><tr><th>No</th><th>Nama</th><th>No. Peserta</th><th>NIK (mask)</th><th>Registrasi</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse ($data['participants'] as $i => $row)
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td>{{ $row['name'] ?? '-' }}</td>
                                    <td>{{ $row['applicant_number'] ?? '-' }}</td>
                                    <td>{{ $row['nik'] ?? '-' }}</td>
                                    <td>{{ $row['registration_number'] ?? '-' }}</td>
                                    <td>{{ $row['status_label'] ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted">Belum ada peserta.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @elseif ($tab === 'asesor')
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead class="table-light"><tr><th>No</th><th>Nama Asesor</th><th>No. Registrasi</th><th>Peran</th><th>Status Penugasan</th><th>Email</th></tr></thead>
                        <tbody>
                            @forelse ($data['assessors'] as $i => $row)
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td>{{ $row['name'] ?? '-' }}</td>
                                    <td>{{ $row['registration_number'] ?? '-' }}</td>
                                    <td>{{ $row['role_label'] ?? '-' }}</td>
                                    <td>{{ $row['status_label'] ?? '-' }}</td>
                                    <td>{{ $row['email'] ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted">Belum ada penugasan asesor yang sah.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @elseif ($tab === 'persiapan')
                @include('physical-certification-administration.activities.partials.document-list', ['types' => [
                    \App\Modules\PhysicalCertificationAdministration\Support\DocumentType::KeputusanPelaksanaan,
                    \App\Modules\PhysicalCertificationAdministration\Support\DocumentType::SuratTugasAsesor,
                    \App\Modules\PhysicalCertificationAdministration\Support\DocumentType::SuratKeteranganTuk,
                ]])
            @elseif ($tab === 'kehadiran')
                @include('physical-certification-administration.activities.partials.document-list', ['types' => [
                    \App\Modules\PhysicalCertificationAdministration\Support\DocumentType::DaftarHadirAsesi,
                    \App\Modules\PhysicalCertificationAdministration\Support\DocumentType::DaftarHadirAsesor,
                    \App\Modules\PhysicalCertificationAdministration\Support\DocumentType::DaftarHadirPenyelenggara,
                ]])
                <div class="small text-muted">Catatan kehadiran tercatat: {{ count($data['attendance'] ?? []) }} baris.</div>
            @elseif ($tab === 'berita-acara')
                @include('physical-certification-administration.activities.partials.document-list', ['types' => [
                    \App\Modules\PhysicalCertificationAdministration\Support\DocumentType::BeritaAcaraPelaksanaan,
                    \App\Modules\PhysicalCertificationAdministration\Support\DocumentType::BeritaAcaraVerifikasi,
                ]])
                <div class="alert alert-info small mb-0 mt-2">
                    Berita Acara Pelaksanaan hanya dapat difinalisasi setelah jadwal selesai dan data pelaksanaan terverifikasi.
                    Berita Acara Verifikasi hanya memverifikasi kelengkapan administrasi dan tidak mengubah rekomendasi/keputusan.
                </div>
            @elseif ($tab === 'hasil-keputusan')
                @include('physical-certification-administration.activities.partials.document-list', ['types' => [
                    \App\Modules\PhysicalCertificationAdministration\Support\DocumentType::RekapHasilAsesmen,
                    \App\Modules\PhysicalCertificationAdministration\Support\DocumentType::RekapKeputusanSertifikasi,
                ]])
                <h6 class="fw-semibold mt-3">Hasil Asesmen (sumber modul hasil)</h6>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead class="table-light"><tr><th>No. Hasil</th><th>Peserta</th><th>Status Hasil</th><th>Rekomendasi Asesor</th><th>Hasil</th></tr></thead>
                        <tbody>
                            @forelse ($data['results'] as $row)
                                <tr>
                                    <td>{{ $row['result_number'] ?? '-' }}</td>
                                    <td>{{ $row['applicant_name'] ?? '-' }}</td>
                                    <td>{{ $row['result_status_label'] ?? '-' }}</td>
                                    <td>{{ $row['recommendation_label'] ?? '-' }}</td>
                                    <td>{{ $row['result_label'] ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted">Belum ada hasil asesmen.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <h6 class="fw-semibold mt-3">Keputusan Sertifikasi</h6>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead class="table-light"><tr><th>No. Keputusan</th><th>Peserta</th><th>Rekomendasi</th><th>Keputusan</th><th>Berlaku</th><th>Dihitung Final</th></tr></thead>
                        <tbody>
                            @forelse ($data['decisions'] as $row)
                                <tr>
                                    <td>{{ $row['decision_number'] ?? '-' }}</td>
                                    <td>{{ $row['applicant_name'] ?? '-' }}</td>
                                    <td>{{ $row['assessor_recommendation_label'] ?? '-' }}</td>
                                    <td>{{ $row['decision_status_label'] ?? '-' }}</td>
                                    <td>{{ $row['is_current'] ? 'Ya' : 'Tidak' }}</td>
                                    <td>{{ $row['is_counted_final'] ? 'Ya' : 'Tidak' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted">Belum ada keputusan sertifikasi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @elseif ($tab === 'dokumentasi')
                <p class="small text-muted">Dokumentasi tersimpan pada penyimpanan privat. Unggah melalui menu Dokumentasi Kegiatan.</p>
                <div class="list-group">
                    @forelse ($data['documentation'] as $doc)
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-semibold">{{ $doc['original_name'] }}</div>
                                <div class="small text-muted">{{ $doc['category'] }} &middot; {{ $doc['mime_type'] }} &middot; {{ number_format((int) $doc['size'], 0, ',', '.') }} byte</div>
                            </div>
                            <a href="{{ route('admin.physical-admin.documentation.download', $doc['id']) }}" class="btn btn-outline-primary btn-sm">Unduh</a>
                        </div>
                    @empty
                        <div class="list-group-item text-muted small">Belum ada dokumentasi kegiatan.</div>
                    @endforelse
                </div>
            @elseif ($tab === 'paket-laporan')
                <div class="d-flex flex-wrap gap-2 mb-2">
                    <a href="{{ route('admin.physical-admin.packages.index') }}" class="btn btn-outline-primary btn-sm">Kelola Paket Laporan Fisik</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead class="table-light"><tr><th>Judul</th><th>Jenis</th><th>Status</th><th>Peringatan</th><th>Aksi</th></tr></thead>
                        <tbody>
                            @forelse ($packages as $package)
                                <tr>
                                    <td>{{ $package->title }}</td>
                                    <td>{{ \App\Modules\PhysicalCertificationAdministration\Support\PackageType::tryFrom($package->package_type)?->label() ?? $package->package_type }}</td>
                                    <td>{{ ucfirst($package->status) }}</td>
                                    <td class="small">{{ implode('; ', $package->warnings ?? []) ?: '-' }}</td>
                                    <td><a href="{{ route('admin.physical-admin.packages.show', $package->id) }}" class="btn btn-outline-secondary btn-sm">Detail</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted">Belum ada paket laporan untuk kegiatan ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @elseif ($tab === 'riwayat-dokumen')
                <h6 class="fw-semibold">Versi Dokumen</h6>
                <div class="table-responsive mb-3">
                    <table class="table table-sm align-middle">
                        <thead class="table-light"><tr><th>Dokumen</th><th>Versi</th><th>Status</th><th>Nomor</th><th>Alasan</th><th>Oleh</th><th>Waktu</th></tr></thead>
                        <tbody>
                            @forelse ($versions as $version)
                                <tr>
                                    <td>{{ $version->document?->title ?? '-' }}</td>
                                    <td>{{ $version->version }}</td>
                                    <td>{{ $version->status }}</td>
                                    <td>{{ $version->document_number ?? '-' }}</td>
                                    <td class="small">{{ $version->revision_reason ?: '-' }}</td>
                                    <td>{{ $version->creator?->name ?? '-' }}</td>
                                    <td class="small">{{ $version->created_at?->format('d-m-Y H:i') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted">Belum ada versi tersimpan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <h6 class="fw-semibold">Riwayat Pencetakan</h6>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead class="table-light"><tr><th>Dokumen</th><th>Nomor</th><th>Format</th><th>Tujuan</th><th>Oleh</th><th>Waktu</th></tr></thead>
                        <tbody>
                            @forelse ($printLogs as $log)
                                <tr>
                                    <td>{{ $log->document?->title ?? $log->document_type }}</td>
                                    <td>{{ $log->document_number ?? '-' }}</td>
                                    <td>{{ $log->format }}</td>
                                    <td>{{ $log->purpose }}</td>
                                    <td>{{ $log->printer?->name ?? '-' }}</td>
                                    <td class="small">{{ $log->printed_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted">Belum ada riwayat pencetakan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
