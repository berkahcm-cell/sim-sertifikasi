@extends('layouts.app')

@section('title', 'Verifikasi Backup')

@section('page-header')
    <x-page-header title="Verifikasi Backup" subtitle="Periksa ulang keberadaan file, checksum SHA-256 arsip, dekripsi (bila terenkripsi), validitas manifest, dan checksum setiap komponen backup.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Backup & Restore', 'url' => route('admin.backup-restore.dashboard')],
                ['label' => 'Verifikasi Backup'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.backup-restore.history.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-clock-history me-1"></i> Riwayat Backup</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('backup-restore._nav')

    <div class="alert alert-secondary small" role="alert">
        <i class="bi bi-info-circle me-1"></i>
        Verifikasi membaca ulang arsip dari penyimpanan dan membandingkannya dengan checksum pada metadata serta manifest. Proses ini mendeteksi file rusak, terpotong, berubah, atau manifest yang tidak konsisten. Verifikasi tidak mengubah isi backup. Backup yang gagal verifikasi ditandai <strong>Gagal Verifikasi</strong> dan memicu notifikasi.
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-patch-check me-1"></i> Daftar Backup untuk Diverifikasi</span>
            <span class="badge text-bg-light border">Total {{ $records->total() }} backup</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>Nama / UUID</th>
                        <th>Jenis</th>
                        <th>Status Backup</th>
                        <th>Status Verifikasi</th>
                        <th>Checksum</th>
                        <th>Ukuran</th>
                        <th>Penyimpanan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($records as $record)
                        <tr>
                            <td class="small">{{ $record->created_at?->format('d-m-Y H:i') }}</td>
                            <td>
                                <div class="fw-semibold">{{ $record->backup_name }}</div>
                                <div class="text-muted small">{{ $record->backup_uuid }}</div>
                                @if ($record->isEncrypted())<span class="badge text-bg-dark">AES-256-GCM</span>@endif
                            </td>
                            <td class="small">{{ $record->backup_type?->label() ?? '-' }}</td>
                            <td><span class="badge text-bg-{{ $record->status?->badgeClass() ?? 'secondary' }}">{{ $record->status?->label() ?? '-' }}</span></td>
                            <td>
                                <span class="badge text-bg-{{ $record->verification_status?->badgeClass() ?? 'secondary' }}">{{ $record->verification_status?->label() ?? '-' }}</span>
                                @if ($record->verification_message)
                                    <div class="text-muted small text-break">{{ \Illuminate\Support\Str::limit($record->verification_message, 120) }}</div>
                                @endif
                                @if ($record->verified_at)
                                    <div class="text-muted small">{{ $record->verified_at->format('d-m-Y H:i') }}</div>
                                @endif
                            </td>
                            <td class="small"><code class="text-break">{{ $record->checksum ? \Illuminate\Support\Str::limit($record->checksum, 16) : '-' }}</code></td>
                            <td class="small">{{ $record->humanSize() }}</td>
                            <td class="small">{{ $diskOptions[$record->storage_disk] ?? $record->storage_disk }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.backup-restore.verify.run', $record) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-success btn-sm"><i class="bi bi-shield-check me-1"></i> Verifikasi</button>
                                </form>
                                @if ($record->isUsable() && ((auth()->user()?->can('backup.download') ?? false) || (auth()->user()?->can('backup.manage') ?? false)))
                                    <a href="{{ route('admin.backup-restore.history.download', $record) }}" class="btn btn-outline-primary btn-sm" title="Unduh"><i class="bi bi-download"></i></a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">Belum ada backup untuk diverifikasi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($records->hasPages())
            <div class="card-footer">{{ $records->links() }}</div>
        @endif
    </div>
@endsection
