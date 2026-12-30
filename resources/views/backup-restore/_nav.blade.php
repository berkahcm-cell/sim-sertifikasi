@php
    $backupUser = auth()->user();
    $backupCanAny = static function (array $permissions) use ($backupUser): bool {
        if ($backupUser === null) {
            return false;
        }

        foreach ($permissions as $permission) {
            if ($backupUser->can($permission)) {
                return true;
            }
        }

        return false;
    };
    $backupIsSuperadmin = (bool) $backupUser?->hasRole('superadmin');
    $backupCanRestore = $backupIsSuperadmin
        && $backupCanAny(['backup.manage', 'backup.restore_database', 'backup.restore_files', 'backup.restore_full']);
    $backupCanCreate = $backupCanAny([
        'backup.manage',
        'backup.create',
        'backup.create_database',
        'backup.create_files',
        'backup.create_full',
    ]);
    $backupNav = [
        ['label' => 'Dashboard Backup', 'route' => 'admin.backup-restore.dashboard', 'icon' => 'bi-speedometer2', 'show' => $backupCanAny(['backup.view', 'backup.manage'])],
        ['label' => 'Buat Backup Baru', 'route' => 'admin.backup-restore.create', 'icon' => 'bi-plus-circle', 'show' => $backupCanCreate],
        ['label' => 'Riwayat Backup', 'route' => 'admin.backup-restore.history.index', 'icon' => 'bi-clock-history', 'show' => $backupCanAny(['backup.view_history', 'backup.manage'])],
        ['label' => 'Jadwal Backup', 'route' => 'admin.backup-restore.schedules.index', 'icon' => 'bi-calendar2-week', 'show' => $backupCanAny(['backup.manage_schedule', 'backup.manage'])],
        ['label' => 'Restore Data', 'route' => 'admin.backup-restore.restore.index', 'icon' => 'bi-arrow-counterclockwise', 'show' => $backupCanRestore],
        ['label' => 'Verifikasi Backup', 'route' => 'admin.backup-restore.verify.index', 'icon' => 'bi-patch-check', 'show' => $backupCanAny(['backup.verify', 'backup.manage'])],
        ['label' => 'Pengaturan Retensi', 'route' => 'admin.backup-restore.retention.index', 'icon' => 'bi-hourglass-split', 'show' => $backupCanAny(['backup.manage_retention', 'backup.manage'])],
        ['label' => 'Riwayat Restore', 'route' => 'admin.backup-restore.restore-history.index', 'icon' => 'bi-journal-arrow-counterclockwise', 'show' => $backupCanAny(['backup.view_history', 'backup.manage'])],
        ['label' => 'Penyimpanan Backup', 'route' => 'admin.backup-restore.storage.index', 'icon' => 'bi-hdd-stack', 'show' => $backupCanAny(['backup.manage_storage', 'backup.manage'])],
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
