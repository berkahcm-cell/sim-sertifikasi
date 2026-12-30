@extends('layouts.app')

@section('title', 'Detail Backup')

@section('page-header')
    <x-page-header title="Detail Backup" subtitle="Informasi lengkap arsip backup: identitas, komponen, checksum, enkripsi, penyimpanan, verifikasi, dan manifest.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Backup & Restore', 'url' => route('admin.backup-restore.dashboard')],
                ['label' => 'Riwayat Backup', 'url' => route('admin.backup-restore.history.index')],
                ['label' => 'Detail Backup'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.backup-restore.history.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('backup-restore._nav')

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card sim-card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-semibold"><i class="bi bi-archive me-1"></i> {{ $record->backup_name }}</span>
                    <span class="badge text-bg-{{ $record->status?->badgeClass() ?? 'secondary' }}">{{ $record->status?->label() ?? '-' }}</span>
                </div>
                <div class="card-body">
                    <dl class="row mb-0 small">
                        <dt class="col-sm-4">Kode Backup</dt>
                        <dd class="col-sm-8"><code>{{ $record->backup_code ?? '-' }}</code></dd>
                        <dt class="col-sm-4">UUID</dt>
                        <dd class="col-sm-8"><code class="text-break">{{ $record->backup_uuid }}</code></dd>
                        <dt class="col-sm-4">Jenis / Scope</dt>
                        <dd class="col-sm-8">{{ $record->backup_type?->label() ?? '-' }} ({{ $record->backup_scope ?? $record->backup_type?->value ?? '-' }})</dd>
                        <dt class="col-sm-4">Dibuat</dt>
                        <dd class="col-sm-8">{{ $record->created_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i:s') }} WIB</dd>
                        <dt class="col-sm-4">Selesai</dt>
                        <dd class="col-sm-8">{{ $record->completed_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i:s') ?? '-' }} WIB</dd>
                        <dt class="col-sm-4">Durasi</dt>
                        <dd class="col-sm-8">{{ $record->duration_seconds !== null ? $record->duration_seconds.' detik' : '-' }}</dd>
                        <dt class="col-sm-4">Pemicu</dt>
                        <dd class="col-sm-8">{{ $record->triggered_by ?? $record->trigger_type ?? '-' }}</dd>
                        <dt class="col-sm-4">Dibuat Oleh</dt>
                        <dd class="col-sm-8">{{ $record->creator?->name ?? 'Sistem' }}</dd>
                        <dt class="col-sm-4">Jadwal</dt>
                        <dd class="col-sm-8">{{ $record->schedule?->name ?? '-' }}</dd>
                        <dt class="col-sm-4">Versi Aplikasi</dt>
                        <dd class="col-sm-8">{{ $record->application_version ?? '-' }}</dd>
                        <dt class="col-sm-4">Versi Database</dt>
                        <dd class="col-sm-8">{{ $record->database_version ?? '-' }}</dd>
                        <dt class="col-sm-4">Nama Database</dt>
                        <dd class="col-sm-8">{{ $record->database_name ?? '-' }}</dd>
                        <dt class="col-sm-4">Lokasi Penyimpanan</dt>
                        <dd class="col-sm-8 text-break">
                            {{ $record->storageLocation?->name ?? $record->storage_disk }}
                            <div class="text-muted">{{ $record->storage_disk }} / {{ $record->storage_path }}</div>
                        </dd>
                        <dt class="col-sm-4">Nama Arsip</dt>
                        <dd class="col-sm-8"><code class="text-break">{{ $record->archive_filename ?? basename((string) $record->storage_path) }}</code></dd>
                        <dt class="col-sm-4">Ukuran</dt>
                        <dd class="col-sm-8">{{ $record->humanSize() }}</dd>
                        <dt class="col-sm-4">Enkripsi</dt>
                        <dd class="col-sm-8">{{ $record->isEncrypted() ? 'AES-256-GCM (versi '.($record->encryption_version ?? 'v1').')' : 'Tidak terenkripsi' }}</dd>
                        <dt class="col-sm-4">Checksum SHA-256</dt>
                        <dd class="col-sm-8"><code class="text-break">{{ $record->checksum ?: ($record->checksum_sha256 ?? '-') }}</code></dd>
                        <dt class="col-sm-4">Status Verifikasi</dt>
                        <dd class="col-sm-8">
                            <span class="badge text-bg-{{ $record->verification_status?->badgeClass() ?? 'secondary' }}">{{ $record->verification_status?->label() ?? '-' }}</span>
                            @if ($record->verified_at)
                                <span class="text-muted ms-1">{{ $record->verified_at->timezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB</span>
                            @endif
                            @if ($record->verification_message)
                                <div class="text-muted text-break">{{ $record->verification_message }}</div>
                            @endif
                        </dd>
                        <dt class="col-sm-4">Retensi</dt>
                        <dd class="col-sm-8">{{ $record->retention_days !== null ? $record->retention_days.' hari' : 'Manual / tidak dibatasi' }} @if ($record->is_protected)<span class="badge text-bg-warning ms-1">Protected</span>@endif</dd>
                        <dt class="col-sm-4">Deskripsi</dt>
                        <dd class="col-sm-8">{{ $record->description ?: '-' }}</dd>
                        @if ($record->error_message)
                            <dt class="col-sm-4 text-danger">Kesalahan</dt>
                            <dd class="col-sm-8 text-danger text-break">{{ $record->error_message }}</dd>
                        @endif
                    </dl>
                </div>
            </div>

            <div class="card sim-card">
                <div class="card-header fw-semibold"><i class="bi bi-list-check me-1"></i> Komponen Backup</div>
                <div class="card-body">
                    @php $detailComponents = (array) data_get($sidecar, 'components', data_get($record->metadata, 'components', [])); @endphp
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Komponen</th>
                                    <th>Format</th>
                                    <th>Ukuran</th>
                                    <th>SHA-256</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($detailComponents as $component)
                                    <tr class="small">
                                        <td>{{ $component['path'] ?? '-' }}</td>
                                        <td>{{ $component['format'] ?? '-' }}</td>
                                        <td>{{ number_format(((int) ($component['size'] ?? 0)) / 1048576, 2, ',', '.') }} MB</td>
                                        <td><code class="text-break">{{ $component['sha256'] ?? '-' }}</code></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted py-3">Tidak ada data komponen.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card sim-card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-gear me-1"></i> Aksi</div>
                <div class="card-body d-grid gap-2">
                    @can('download', $record)
                        @if ($record->isUsable())
                            <a href="{{ route('admin.backup-restore.history.download', $record) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-download me-1"></i> Unduh Arsip</a>
                        @endif
                    @endcan
                    @can('verify', $record)
                        <form method="POST" action="{{ route('admin.backup-restore.history.verify', $record) }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-success btn-sm w-100"><i class="bi bi-patch-check me-1"></i> Verifikasi Integritas</button>
                        </form>
                    @endcan
                    @can('restore', $record)
                        @if ($record->isUsable())
                            <a href="{{ route('admin.backup-restore.restore.show', $record) }}" class="btn btn-outline-danger btn-sm"><i class="bi bi-arrow-counterclockwise me-1"></i> Tinjau Restore</a>
                        @endif
                    @endcan
                    @can('delete', $record)
                        <form method="POST" action="{{ route('admin.backup-restore.history.protect', $record) }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-warning btn-sm w-100"><i class="bi bi-shield me-1"></i> {{ $record->is_protected ? 'Lepas Proteksi' : 'Proteksi Backup' }}</button>
                        </form>
                    @endcan
                </div>
            </div>

            @if (is_array($sidecar))
                <div class="card sim-card">
                    <div class="card-header fw-semibold"><i class="bi bi-file-earmark-code me-1"></i> Manifest Pendamping</div>
                    <div class="card-body small">
                        <dl class="row mb-0">
                            <dt class="col-5">Skema</dt><dd class="col-7">{{ $sidecar['schema_version'] ?? '-' }}</dd>
                            <dt class="col-5">Dibuat</dt><dd class="col-7">{{ $sidecar['created_at'] ?? '-' }}</dd>
                            <dt class="col-5">Jenis</dt><dd class="col-7">{{ $sidecar['backup_type'] ?? '-' }}</dd>
                            <dt class="col-5">Checksum Paket</dt><dd class="col-7"><code class="text-break">{{ $sidecar['package_checksum'] ?? '-' }}</code></dd>
                            <dt class="col-5">Ukuran Paket</dt><dd class="col-7">{{ isset($sidecar['package_size']) ? number_format(((int) $sidecar['package_size']) / 1048576, 2, ',', '.') . ' MB' : '-' }}</dd>
                        </dl>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
