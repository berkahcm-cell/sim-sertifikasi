@php
    $backupUser = auth()->user();
    $backupNav = [
        ['label' => 'Dashboard Backup', 'route' => 'admin.backup-restore.dashboard', 'icon' => 'bi-speedometer2', 'show' => $backupUser?->can('backup.view')],
        ['label' => 'Buat Backup Baru', 'route' => 'admin.backup-restore.create', 'icon' => 'bi-plus-circle', 'show' => $backupUser?->can('backup.create')],
        ['label' => 'Riwayat Backup', 'route' => 'admin.backup-restore.history.index', 'icon' => 'bi-clock-history', 'show' => $backupUser?->can('backup.view_history')],
        ['label' => 'Jadwal Backup', 'route' => 'admin.backup-restore.schedules.index', 'icon' => 'bi-calendar2-week', 'show' => $backupUser?->can('backup.manage_schedule')],
        ['label' => 'Restore Data', 'route' => 'admin.backup-restore.restore.index', 'icon' => 'bi-arrow-counterclockwise', 'show' => $backupUser?->hasRole('superadmin') && $backupUser?->can('backup.restore')],
        ['label' => 'Verifikasi Backup', 'route' => 'admin.backup-restore.verify.index', 'icon' => 'bi-patch-check', 'show' => $backupUser?->can('backup.verify')],
        ['label' => 'Pengaturan Retensi', 'route' => 'admin.backup-restore.retention.index', 'icon' => 'bi-hourglass-split', 'show' => $backupUser?->can('backup.manage_retention')],
        ['label' => 'Riwayat Restore', 'route' => 'admin.backup-restore.restore-history.index', 'icon' => 'bi-journal-arrow-counterclockwise', 'show' => $backupUser?->can('backup.view_history')],
        ['label' => 'Penyimpanan Backup', 'route' => 'admin.backup-restore.storage.index', 'icon' => 'bi-hdd-stack', 'show' => $backupUser?->can('backup.manage_storage')],
    ];
@endphp

<ul class="nav nav-pills flex-wrap gap-1 mb-3" aria-label="Navigasi Backup & Restore">
    @foreach ($backupNav as $item)
        @if ($item['show'])
            <li class="nav-item">
                <a href="{{ route($item['route']) }}"
                   class="nav-link btn-sm py-1 px-2 {{ request()->routeIs(str_replace('.index', '.*', $item['route'])) || request()->routeIs($item['route']) ? 'active' : 'bg-light border text-dark' }}">
                    <i class="bi {{ $item['icon'] }} me-1"></i>{{ $item['label'] }}
                </a>
            </li>
        @endif
    @endforeach
</ul>
