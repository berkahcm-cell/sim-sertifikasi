@extends('layouts.app')

@section('title', 'Riwayat Restore')

@section('page-header')
    <x-page-header title="Riwayat Restore" subtitle="Catatan setiap permintaan restore database atau full backup: pengguna, alasan, status, safety backup, hasil verifikasi pasca-restore, dan kesalahan bila ada.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Backup & Restore', 'url' => route('admin.backup-restore.dashboard')],
                ['label' => 'Riwayat Restore'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @php
                $rhUser = auth()->user();
                $rhCanRestore = (bool) $rhUser?->hasRole('superadmin') && (
                    ($rhUser?->can('backup.manage') ?? false)
                    || ($rhUser?->can('backup.restore_database') ?? false)
                    || ($rhUser?->can('backup.restore_files') ?? false)
                    || ($rhUser?->can('backup.restore_full') ?? false)
                );
            @endphp
            @if ($rhCanRestore)
                <a href="{{ route('admin.backup-restore.restore.index') }}" class="btn btn-outline-danger btn-sm"><i class="bi bi-arrow-counterclockwise me-1"></i> Restore Data</a>
            @endif
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('backup-restore._nav')

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.backup-restore.restore-history.index') }}" class="row g-2 align-items-end">
                <div class="col-6 col-md-3">
                    <label for="restore-status" class="form-label small fw-semibold">Status Restore</label>
                    <select id="restore-status" name="status" class="form-select form-select-sm">
                        <option value="">Semua status</option>
                        @foreach ($statusOptions as $value => $label)
                            <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                    <a href="{{ route('admin.backup-restore.restore-history.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-journal-arrow-counterclockwise me-1"></i> Riwayat Restore</span>
            <span class="badge text-bg-light border">Total {{ $histories->total() }} restore</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Waktu</th>
                        <th>Backup</th>
                        <th>Jenis</th>
                        <th>Target</th>
                        <th>Diminta Oleh</th>
                        <th>Alasan</th>
                        <th>Status</th>
                        <th>Safety Backup</th>
                        <th>Verifikasi / Kesalahan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($histories as $history)
                        <tr>
                            <td class="small">
                                <div>{{ $history->created_at?->format('d-m-Y H:i') }}</div>
                                <div class="text-muted">Mulai: {{ $history->started_at?->format('H:i:s') ?? '-' }}</div>
                                <div class="text-muted">Selesai: {{ $history->completed_at?->format('H:i:s') ?? '-' }}</div>
                            </td>
                            <td class="small">
                                @if ($history->backupRecord)
                                    <div class="fw-semibold">{{ $history->backupRecord->backup_name }}</div>
                                    <div class="text-muted">{{ $history->backupRecord->backup_uuid }}</div>
                                    <div class="text-muted">{{ $history->backupRecord->backup_type?->label() ?? '-' }} &middot; {{ $history->backupRecord->humanSize() }}</div>
                                @else
                                    <span class="text-muted">Backup #{{ $history->backup_record_id }} (tidak ditemukan)</span>
                                @endif
                            </td>
                            <td class="small">{{ ['full' => 'Full Restore', 'file' => 'File Restore', 'database' => 'Database Restore'][$history->restore_type ?? 'database'] ?? 'Restore' }}</td>
                            <td class="small">{{ $history->target_environment ?? 'production' }}</td>
                            <td class="small">{{ $history->requester?->name ?? '-' }}</td>
                            <td class="small" style="max-width: 240px;">{{ $history->restore_reason }}</td>
                            <td>
                                <span class="badge text-bg-{{ $history->status?->badgeClass() ?? 'secondary' }}">{{ $history->status?->label() ?? '-' }}</span>
                            </td>
                            <td class="small">
                                @if ($history->preRestoreBackup)
                                    {{ $history->preRestoreBackup->backup_name }}
                                    <div class="text-muted">{{ $history->preRestoreBackup->backup_uuid }}</div>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="small">
                                @if ($history->error_message)
                                    <div class="text-danger text-break">{{ $history->error_message }}</div>
                                @endif
                                @if (is_array($history->verification_result))
                                    <div class="text-muted">
                                        DB: {{ ($history->verification_result['database_connected'] ?? false) ? 'terhubung' : '-' }},
                                        migrasi: {{ $history->verification_result['migrations_count'] ?? '-' }},
                                        pengguna: {{ $history->verification_result['users_count'] ?? '-' }},
                                        file: {{ $history->verification_result['files_restored'] ?? '-' }},
                                        konsistensi: {{ ($history->verification_result['file_consistency_ok'] ?? false) ? 'OK' : 'tidak' }}
                                    </div>
                                    <div class="text-muted">Diverifikasi: {{ $history->verification_result['verified_at'] ?? '-' }}</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">Belum ada riwayat restore.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($histories->hasPages())
            <div class="card-footer">{{ $histories->links() }}</div>
        @endif
    </div>
@endsection
