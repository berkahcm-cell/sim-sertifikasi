@extends('layouts.app')

@section('title', 'Restore Data')

@section('page-header')
    <x-page-header title="Restore Data" subtitle="Pulihkan database atau full backup yang telah terverifikasi. Restore hanya dapat dilakukan oleh Superadmin dengan autentikasi ulang dan konfirmasi eksplisit.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Backup & Restore', 'url' => route('admin.backup-restore.dashboard')],
                ['label' => 'Restore Data'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.backup-restore.restore-history.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-journal-arrow-counterclockwise me-1"></i> Riwayat Restore</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('backup-restore._nav')

    @if ($activeRestore)
        <div class="alert alert-warning small" role="alert">
            <i class="bi bi-hourglass-split me-1"></i>
            Terdapat proses restore yang belum selesai:
            <strong>{{ ['full' => 'Full Restore', 'file' => 'File Restore', 'database' => 'Database Restore'][$activeRestore->restore_type ?? 'database'] ?? 'Restore' }}</strong>
            (status {{ $activeRestore->status?->label() ?? '-' }}, backup #{{ $activeRestore->backup_record_id }}, diminta {{ $activeRestore->requester?->name ?? '-' }}).
            Restore baru diblokir sampai proses tersebut selesai.
        </div>
    @endif

    <div class="alert alert-danger small" role="alert">
        <i class="bi bi-exclamation-octagon-fill me-1"></i>
        <strong>Peringatan kehilangan data:</strong> restore akan menimpa database dan/atau file aplikasi saat ini dengan kondisi pada waktu backup. Seluruh perubahan setelah tanggal backup akan hilang. Restore tidak pernah dijalankan melalui tautan GET dan sistem akan membuat <em>safety backup</em> sebelum penimpaan bila memungkinkan.
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-arrow-counterclockwise me-1"></i> Backup yang Dapat Direstore</span>
            <span class="badge text-bg-light border">Total {{ $records->total() }} backup</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tanggal Backup</th>
                        <th>Nama / UUID</th>
                        <th>Jenis</th>
                        <th>Versi Aplikasi</th>
                        <th>Ukuran / Komponen</th>
                        <th>Verifikasi</th>
                        <th>Penyimpanan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($records as $record)
                        <tr>
                            <td class="small">
                                <div>{{ ($record->completed_at ?? $record->created_at)?->format('d-m-Y H:i') }} WIB</div>
                                <div class="text-muted">{{ $record->created_at?->format('Y-m-d H:i:s') }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $record->backup_name }}</div>
                                <div class="text-muted small">{{ $record->backup_uuid }}</div>
                                @if ($record->is_protected)<span class="badge text-bg-warning">Protected</span>@endif
                                @if ($record->isEncrypted())<span class="badge text-bg-dark">Encrypted</span>@endif
                            </td>
                            <td class="small">{{ $record->backup_type?->label() ?? '-' }}</td>
                            <td class="small">{{ $record->application_version ?? '-' }}</td>
                            <td class="small">
                                {{ $record->humanSize() }}
                                <div class="text-muted">{{ count((array) data_get($record->metadata, 'components', [])) }} komponen</div>
                            </td>
                            <td>
                                <span class="badge text-bg-{{ $record->verification_status?->badgeClass() ?? 'secondary' }}">{{ $record->verification_status?->label() ?? '-' }}</span>
                            </td>
                            <td class="small">{{ $record->storage_disk }}</td>
                            <td>
                                @if ($activeRestore)
                                    <button type="button" class="btn btn-outline-secondary btn-sm" disabled><i class="bi bi-slash-circle me-1"></i> Diblokir</button>
                                @else
                                    <a href="{{ route('admin.backup-restore.restore.show', $record) }}" class="btn btn-outline-danger btn-sm"><i class="bi bi-arrow-counterclockwise me-1"></i> Tinjau Restore</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Belum ada backup database, file, atau full yang berstatus usable untuk direstore.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($records->hasPages())
            <div class="card-footer">{{ $records->links() }}</div>
        @endif
    </div>
@endsection
