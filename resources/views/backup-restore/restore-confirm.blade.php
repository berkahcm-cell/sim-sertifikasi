@extends('layouts.app')

@section('title', 'Konfirmasi Akhir Restore')

@section('page-header')
    <x-page-header title="Konfirmasi Akhir Restore" subtitle="Langkah terakhir sebelum restore dieksekusi. Tidak ada restore yang berjalan sebelum tombol konfirmasi akhir ditekan.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Backup & Restore', 'url' => route('admin.backup-restore.dashboard')],
                ['label' => 'Restore Data', 'url' => route('admin.backup-restore.restore.index')],
                ['label' => 'Tinjau', 'url' => route('admin.backup-restore.restore.show', $record)],
                ['label' => 'Konfirmasi'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.backup-restore.restore.show', $record) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('backup-restore._nav')

    <div class="card border-danger sim-card mb-3">
        <div class="card-header bg-danger text-white fw-semibold"><i class="bi bi-exclamation-octagon-fill me-1"></i> Konfirmasi Eksekusi Restore</div>
        <div class="card-body">
            <div class="alert alert-danger small" role="alert">
                <strong>PERINGATAN DATA LOSS:</strong> Tindakan ini akan menimpa {{ $record->backup_type === \App\Modules\BackupRestore\Enums\BackupType::Full ? 'database PostgreSQL dan file aplikasi' : ($record->backup_type === \App\Modules\BackupRestore\Enums\BackupType::File ? 'file aplikasi' : 'database PostgreSQL') }} dengan kondisi backup tanggal <strong>{{ ($record->completed_at ?? $record->created_at)?->format('d-m-Y H:i:s') }} WIB</strong>. Semua data yang dibuat setelah waktu tersebut akan hilang dan tidak dapat dikembalikan kecuali dari safety backup yang dibuat otomatis (bila berhasil). Aplikasi akan masuk mode pemeliharaan selama proses.
            </div>

            @if ($activeRestore)
                <div class="alert alert-warning small" role="alert">
                    <i class="bi bi-hourglass-split me-1"></i> Proses restore lain sedang berlangsung. Konfirmasi eksekusi akan ditolak sampai proses tersebut selesai.
                </div>
            @endif

            <div class="row g-3 mb-3 small">
                <div class="col-md-6">
                    <div class="border rounded p-2 h-100">
                        <div class="text-muted text-uppercase fw-semibold">Backup</div>
                        <div class="fw-bold">{{ $record->backup_name }}</div>
                        <div><code class="text-break">{{ $record->backup_uuid }}</code></div>
                        <div>{{ $record->backup_type?->label() }} &middot; {{ $record->humanSize() }} &middot; versi aplikasi {{ $record->application_version ?? '-' }}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="border rounded p-2 h-100">
                        <div class="text-muted text-uppercase fw-semibold">Otorisasi</div>
                        <div>Target environment: <span class="fw-semibold">{{ $authorization['target_environment'] ?? 'production' }}</span></div>
                        <div>Alasan: {{ $authorization['reason'] ?? '-' }}</div>
                        <div>Berlaku sampai: {{ \Illuminate\Support\Carbon::createFromTimestamp((int) ($authorization['expires_at'] ?? 0))->timezone('Asia/Jakarta')->format('d-m-Y H:i:s') }} WIB</div>
                        <div>Token otorisasi bersifat sekali pakai.</div>
                    </div>
                </div>
            </div>

            <div class="mb-3 small">
                <div class="fw-semibold mb-1">Pemeriksaan pra-restore:</div>
                <ul class="list-group list-group-flush">
                    @foreach (($preflight['checks'] ?? []) as $key => $check)
                        <li class="list-group-item px-0 py-1 d-flex justify-content-between gap-2">
                            <span>{{ $check['label'] ?? $key }} &mdash; <span class="text-muted">{{ $check['message'] ?? '' }}</span></span>
                            <span class="badge text-bg-{{ ($check['ok'] ?? false) ? 'success' : 'danger' }}">{{ ($check['ok'] ?? false) ? 'OK' : 'Gagal' }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <form method="POST" action="{{ route('admin.backup-restore.restore.execute', $record) }}" onsubmit="return confirm('Eksekusi restore sekarang? Database dan/atau file aplikasi akan ditimpa dan data setelah tanggal backup akan hilang.');">
                @csrf
                <input type="hidden" name="authorization_token" value="{{ $authorization['token'] ?? '' }}">
                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-danger" @disabled($activeRestore)><i class="bi bi-arrow-counterclockwise me-1"></i> Ya, Eksekusi Restore Sekarang</button>
                    <a href="{{ route('admin.backup-restore.restore.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
