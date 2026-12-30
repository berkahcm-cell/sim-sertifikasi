@extends('layouts.app')

@php
    $dashUser = auth()->user();
    $dashCanManage = $dashUser?->can('backup.manage') ?? false;
    $dashCanCreate = $dashCanManage || ($dashUser?->can('backup.create') ?? false)
        || ($dashUser?->can('backup.create_database') ?? false)
        || ($dashUser?->can('backup.create_files') ?? false)
        || ($dashUser?->can('backup.create_full') ?? false);
    $dashIsSuperadmin = (bool) $dashUser?->hasRole('superadmin');
    $dashCanRestoreDb = $dashIsSuperadmin && ($dashCanManage || ($dashUser?->can('backup.restore_database') ?? false));
    $dashCanRestoreFiles = $dashIsSuperadmin && ($dashCanManage || ($dashUser?->can('backup.restore_files') ?? false));
    $dashCanRestoreFull = $dashIsSuperadmin && ($dashCanManage || ($dashUser?->can('backup.restore_full') ?? false));
    $dashMenu = [
        ['label' => 'Dashboard Backup', 'desc' => 'Ringkasan kondisi backup', 'route' => 'admin.backup-restore.dashboard', 'icon' => 'bi-speedometer2', 'show' => ($dashUser?->can('backup.view') ?? false) || $dashCanManage],
        ['label' => 'Buat Backup Baru', 'desc' => 'Database, file, atau full backup', 'route' => 'admin.backup-restore.create', 'icon' => 'bi-plus-circle', 'show' => $dashCanCreate],
        ['label' => 'Riwayat Backup', 'desc' => 'Daftar seluruh arsip backup', 'route' => 'admin.backup-restore.history.index', 'icon' => 'bi-clock-history', 'show' => ($dashUser?->can('backup.view_history') ?? false) || $dashCanManage],
        ['label' => 'Jadwal Backup Otomatis', 'desc' => 'Atur jadwal harian, mingguan, bulanan', 'route' => 'admin.backup-restore.schedules.index', 'icon' => 'bi-calendar2-week', 'show' => ($dashUser?->can('backup.manage_schedule') ?? false) || $dashCanManage],
        ['label' => 'Restore Database', 'desc' => 'Pulihkan data PostgreSQL', 'route' => 'admin.backup-restore.restore.index', 'icon' => 'bi-database-fill-down', 'show' => $dashCanRestoreDb],
        ['label' => 'Restore File', 'desc' => 'Pulihkan file dan dokumen', 'route' => 'admin.backup-restore.restore.index', 'icon' => 'bi-folder-symlink', 'show' => $dashCanRestoreFiles],
        ['label' => 'Full Restore', 'desc' => 'Pulihkan database dan file', 'route' => 'admin.backup-restore.restore.index', 'icon' => 'bi-arrow-counterclockwise', 'show' => $dashCanRestoreFull],
        ['label' => 'Verifikasi Backup', 'desc' => 'Periksa checksum dan manifest', 'route' => 'admin.backup-restore.verify.index', 'icon' => 'bi-patch-check', 'show' => ($dashUser?->can('backup.verify') ?? false) || $dashCanManage],
        ['label' => 'Pengaturan Retensi', 'desc' => 'Kebijakan masa simpan arsip', 'route' => 'admin.backup-restore.retention.index', 'icon' => 'bi-hourglass-split', 'show' => ($dashUser?->can('backup.manage_retention') ?? false) || $dashCanManage],
        ['label' => 'Riwayat Restore', 'desc' => 'Catatan permintaan restore', 'route' => 'admin.backup-restore.restore-history.index', 'icon' => 'bi-journal-arrow-counterclockwise', 'show' => ($dashUser?->can('backup.view_history') ?? false) || $dashCanManage],
        ['label' => 'Penyimpanan Backup', 'desc' => 'Lokasi dan kapasitas arsip', 'route' => 'admin.backup-restore.storage.index', 'icon' => 'bi-hdd-stack', 'show' => ($dashUser?->can('backup.manage_storage') ?? false) || $dashCanManage],
    ];
@endphp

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
            @if ($dashCanCreate)
                <a href="{{ route('admin.backup-restore.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> Buat Backup Baru</a>
            @endif
            @if (($dashUser?->can('backup.view_history') ?? false) || $dashCanManage)
                <a href="{{ route('admin.backup-restore.history.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-clock-history me-1"></i> Riwayat Backup</a>
            @endif
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('backup-restore._nav')

    <div class="row g-2 mb-3">
        @foreach ($dashMenu as $menu)
            @continue(! $menu['show'])
            <div class="col-6 col-md-4 col-xl-3">
                <a href="{{ route($menu['route']) }}" class="card sim-card h-100 text-decoration-none text-reset">
                    <div class="card-body py-2 px-3">
                        <div class="d-flex align-items-center gap-2">
                            <span class="btn btn-sm btn-light border"><i class="bi {{ $menu['icon'] }}"></i></span>
                            <span class="min-w-0">
                                <span class="d-block fw-semibold small">{{ $menu['label'] }}</span>
                                <span class="d-block text-muted" style="font-size:.72rem;">{{ $menu['desc'] }}</span>
                            </span>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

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
                        <div class="fw-bold">{{ ['full' => 'Full Restore', 'file' => 'File Restore', 'database' => 'Database Restore'][$summary['last_restore']->restore_type ?? 'database'] ?? 'Restore' }}</div>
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
