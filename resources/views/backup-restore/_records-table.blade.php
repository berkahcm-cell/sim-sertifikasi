@php
    $tableUser = auth()->user();
    $canManageAll = $tableUser?->can('backup.manage') ?? false;
    $canView = ($tableUser?->can('backup.view') ?? false) || ($tableUser?->can('backup.view_history') ?? false) || $canManageAll;
    $canDownload = ($tableUser?->can('backup.download') ?? false) || $canManageAll;
    $canVerify = ($tableUser?->can('backup.verify') ?? false) || $canManageAll;
    $canDelete = ($tableUser?->can('backup.delete') ?? false) || $canManageAll;
    $canRestore = ($tableUser?->hasRole('superadmin') ?? false) && (
        $canManageAll
        || ($tableUser?->can('backup.restore_database') ?? false)
        || ($tableUser?->can('backup.restore_files') ?? false)
        || ($tableUser?->can('backup.restore_full') ?? false)
    );
@endphp

<div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>Tanggal</th>
                <th>Nama / UUID</th>
                <th>Jenis</th>
                <th>Status</th>
                <th>Verifikasi</th>
                <th>Ukuran</th>
                <th>Penyimpanan</th>
                <th>Pengguna</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($records as $record)
                <tr>
                    <td class="small">
                        <div>{{ ($record->completed_at ?? $record->created_at)?->format('d-m-Y H:i') }}</div>
                        <div class="text-muted">{{ $record->created_at?->format('Y-m-d H:i') }} WIB</div>
                    </td>
                    <td>
                        <div class="fw-semibold">{{ $record->backup_name }}</div>
                        <div class="text-muted small">{{ $record->backup_uuid }}</div>
                        @if ($record->is_protected)
                            <span class="badge text-bg-warning"><i class="bi bi-shield-lock me-1"></i>Protected</span>
                        @endif
                        @if ($record->isEncrypted())
                            <span class="badge text-bg-dark"><i class="bi bi-lock me-1"></i>AES-256-GCM</span>
                        @endif
                    </td>
                    <td class="small">{{ $record->backup_type?->label() ?? '-' }}</td>
                    <td>
                        <span class="badge text-bg-{{ $record->status?->badgeClass() ?? 'secondary' }}">{{ $record->status?->label() ?? '-' }}</span>
                    </td>
                    <td>
                        <span class="badge text-bg-{{ $record->verification_status?->badgeClass() ?? 'secondary' }}">{{ $record->verification_status?->label() ?? '-' }}</span>
                        @if ($record->verification_message)
                            <div class="text-muted small text-break">{{ \Illuminate\Support\Str::limit($record->verification_message, 90) }}</div>
                        @endif
                    </td>
                    <td class="small text-nowrap">{{ $record->humanSize() }}</td>
                    <td class="small">
                        {{ $diskOptions[$record->storage_disk] ?? $record->storage_disk }}
                        <div class="text-muted text-break">{{ $record->storage_path }}</div>
                    </td>
                    <td class="small">{{ $record->creator?->name ?? 'Sistem' }}</td>
                    <td>
                        <div class="d-flex flex-wrap gap-1">
                            @if ($canView)
                                <a href="{{ route('admin.backup-restore.history.show', $record) }}" class="btn btn-outline-secondary btn-sm" title="Detail"><i class="bi bi-eye"></i></a>
                            @endif
                            @if ($record->isUsable() && $canRestore)
                                <a href="{{ route('admin.backup-restore.restore.show', $record) }}" class="btn btn-outline-danger btn-sm" title="Restore"><i class="bi bi-arrow-counterclockwise"></i></a>
                            @endif
                            @if ($canDownload)
                                <a href="{{ route('admin.backup-restore.history.download', $record) }}" class="btn btn-outline-primary btn-sm" title="Unduh"><i class="bi bi-download"></i></a>
                            @endif
                            @if ($canVerify)
                                <form method="POST" action="{{ route('admin.backup-restore.history.verify', $record) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-success btn-sm" title="Verifikasi"><i class="bi bi-patch-check"></i></button>
                                </form>
                            @endif
                            @if ($canDelete)
                                <form method="POST" action="{{ route('admin.backup-restore.history.protect', $record) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-warning btn-sm" title="{{ $record->is_protected ? 'Lepas proteksi' : 'Proteksi backup' }}">
                                        <i class="bi {{ $record->is_protected ? 'bi-shield-fill-check' : 'bi-shield' }}"></i>
                                    </button>
                                </form>
                                <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteBackupModal{{ $record->id }}" title="Hapus"><i class="bi bi-trash"></i></button>
                            @endif
                        </div>

                        @if ($canDelete)
                            <div class="modal fade" id="deleteBackupModal{{ $record->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <form method="POST" action="{{ route('admin.backup-restore.history.destroy', $record) }}" class="modal-content">
                                        @csrf
                                        @method('DELETE')
                                        <div class="modal-header">
                                            <h5 class="modal-title">Konfirmasi Hapus Backup</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="alert alert-danger small mb-2">
                                                Penghapusan menghapus file arsip dan manifest secara permanen serta dicatat di audit log. Backup protected dan satu-satunya backup valid tidak dapat dihapus.
                                            </div>
                                            <p class="small mb-2">Ketik nama backup <strong>{{ $record->backup_name }}</strong> untuk konfirmasi:</p>
                                            <input type="text" name="confirm_name" class="form-control" required autocomplete="off" placeholder="{{ $record->backup_name }}">
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn btn-danger btn-sm" @disabled($record->is_protected)>Hapus Backup</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center text-muted py-4">Belum ada backup yang sesuai filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@if ($records->hasPages())
    <div class="card-footer">{{ $records->links() }}</div>
@endif
