@extends('layouts.app')

@section('title', 'Dashboard Backup & Restore')

@section('page-header')
    <x-page-header title="Dashboard Backup & Restore" subtitle="Pemantauan kondisi backup database, file, dan full backup, jadwal otomatis, verifikasi integritas, serta kesiapan penyimpanan.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Pengaturan Aplikasi'],
                ['label' => 'Backup & Restore'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @if (auth()->user()?->can('backup.create'))
                <a href="{{ route('admin.backup-restore.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> Buat Backup Baru</a>
            @endif
            @if (auth()->user()?->can('backup.view_history'))
                <a href="{{ route('admin.backup-restore.history.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-clock-history me-1"></i> Riwayat Backup</a>
            @endif
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('backup-restore._nav')

    @if ($summary['failed_count'] > 0)
        <div class="alert alert-danger small" role="alert">
            <i class="bi bi-exclamation-octagon-fill me-1"></i>
            Terdapat <strong>{{ $summary['failed_count'] }}</strong> backup berstatus gagal. Periksa riwayat dan pesan kesalahan sebelum mengandalkan backup terbaru.
        </div>
    @endif

    @if ($summary['unverified_count'] > 0)
        <div class="alert alert-warning small" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            Terdapat <strong>{{ $summary['unverified_count'] }}</strong> backup selesai namun belum terverifikasi. Jalankan verifikasi agar integritas checksum dan manifest dipastikan.
        </div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="text-muted small text-uppercase fw-semibold">Backup Terakhir</div>
                    @if ($summary['last_backup'])
                        <div class="fw-bold text-break">{{ $summary['last_backup']->backup_name }}</div>
                        <div class="small text-muted">{{ $summary['last_backup']->backup_type?->label() }} &middot; {{ ($summary['last_backup']->completed_at ?? $summary['last_backup']->created_at)?->format('d-m-Y H:i') }} WIB</div>
                        <span class="badge text-bg-{{ $summary['last_backup']->status?->badgeClass() ?? 'secondary' }} mt-1">{{ $summary['last_backup']->status?->label() ?? '-' }}</span>
                    @else
                        <div class="fw-bold">Belum ada backup</div>
                        <div class="small text-muted">Buat backup pertama untuk melindungi data.</div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="text-muted small text-uppercase fw-semibold">Total Backup</div>
                    <div class="fs-3 fw-bold">{{ $summary['total_count'] }}</div>
                    <div class="small text-muted">{{ $summary['available_count'] }} usable &middot; {{ $summary['protected_count'] }} protected</div>
                    <div class="small text-muted">Total ukuran: {{ number_format($summary['total_size'] / 1048576, 2, ',', '.') }} MB</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="text-muted small text-uppercase fw-semibold">Jadwal Berikutnya</div>
                    @if ($summary['next_schedule'])
                        <div class="fw-bold">{{ $summary['next_schedule']->name }}</div>
                        <div class="small text-muted">{{ $summary['next_schedule']->backup_type?->label() }} &middot; {{ $summary['next_schedule']->frequencyLabel() }}</div>
                        <div class="small mt-1"><i class="bi bi-calendar-event me-1"></i>{{ $summary['next_schedule']->next_run_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB</div>
                    @else
                        <div class="fw-bold">Tidak ada jadwal aktif</div>
                        <div class="small text-muted">Aktifkan jadwal backup otomatis.</div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="text-muted small text-uppercase fw-semibold">Restore Terakhir</div>
                    @if ($summary['last_restore'])
                        <div class="fw-bold">{{ $summary['last_restore']->restore_type === 'full' ? 'Full Restore' : 'Database Restore' }}</div>
                        <div class="small text-muted">oleh {{ $summary['last_restore']->requester?->name ?? '-' }}</div>
                        <div class="small">{{ ($summary['last_restore']->completed_at ?? $summary['last_restore']->created_at)?->format('d-m-Y H:i') }} WIB</div>
                        <span class="badge text-bg-{{ $summary['last_restore']->status?->badgeClass() ?? 'secondary' }} mt-1">{{ $summary['last_restore']->status?->label() ?? '-' }}</span>
                    @else
                        <div class="fw-bold">Belum ada restore</div>
                        <div class="small text-muted">Riwayat restore akan tampil di sini.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="card sim-card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-hdd-stack me-1"></i> Status Penyimpanan Backup</span>
            @if (auth()->user()?->can('backup.manage_storage'))
                <a href="{{ route('admin.backup-restore.storage.index') }}" class="btn btn-outline-secondary btn-sm">Pengaturan Penyimpanan</a>
            @endif
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Lokasi</th>
                        <th>Status Koneksi</th>
                        <th>Jumlah Backup</th>
                        <th>Total Ukuran</th>
                        <th>Kapasitas</th>
                        <th>Backup Terakhir</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($disks as $disk => $info)
                        @php $st = $info['stats']; $status = $info['status']; @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $info['label'] }}</div>
                                <div class="text-muted small">{{ $status['path'] ?? $disk }} @if ($disk === $defaultDisk)<span class="badge text-bg-light border">Default</span>@endif</div>
                            </td>
                            <td>
                                @if (! $status['configured'])
                                    <span class="badge text-bg-secondary">Belum dikonfigurasi</span>
                                @elseif ($status['connected'])
                                    <span class="badge text-bg-success">Terhubung</span>
                                @else
                                    <span class="badge text-bg-danger">Tidak terhubung</span>
                                @endif
                                <div class="text-muted small text-break">{{ $status['message'] }}</div>
                            </td>
                            <td>{{ $st['total_backups'] }}</td>
                            <td>{{ number_format($st['total_size'] / 1048576, 2, ',', '.') }} MB</td>
                            <td class="small">
                                @if ($st['capacity_free'] !== null)
                                    Sisa {{ number_format($st['capacity_free'] / 1048576, 1, ',', '.') }} MB
                                    @if ($st['usage_percent'] !== null)
                                        <div class="text-muted">Terpakai {{ number_format($st['usage_percent'], 1, ',', '.') }}%</div>
                                    @endif
                                    @if ($st['near_full'])
                                        <span class="badge text-bg-warning">Hampir penuh</span>
                                    @endif
                                @else
                                    <span class="text-muted">Tidak diketahui</span>
                                @endif
                            </td>
                            <td class="small">{{ $st['last_backup_at'] ? \Illuminate\Support\Carbon::parse($st['last_backup_at'])->format('d-m-Y H:i') : '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-clock-history me-1"></i> Backup Terbaru</span>
            <a href="{{ route('admin.backup-restore.history.index') }}" class="btn btn-link btn-sm p-0">Lihat semua riwayat</a>
        </div>
        <div class="card-body pb-0">
            @include('backup-restore._filters', [
                'action' => route('admin.backup-restore.dashboard'),
                'filters' => $filters,
                'typeOptions' => $typeOptions,
                'statusOptions' => $statusOptions,
                'userOptions' => $userOptions,
                'diskOptions' => $diskOptions,
            ])
        </div>
        @include('backup-restore._records-table', ['records' => $records, 'diskOptions' => $diskOptions])
    </div>
@endsection
