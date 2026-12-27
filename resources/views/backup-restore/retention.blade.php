@extends('layouts.app')

@section('title', 'Pengaturan Retensi Backup')

@section('page-header')
    <x-page-header title="Pengaturan Retensi Backup" subtitle="Atur masa simpan backup harian, mingguan, bulanan, dan manual. Backup protected, backup dalam proses restore, serta satu-satunya backup valid tidak pernah dihapus otomatis.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Backup & Restore', 'url' => route('admin.backup-restore.dashboard')],
                ['label' => 'Pengaturan Retensi'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    @include('backup-restore._nav')

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card sim-card">
                <div class="card-header fw-semibold"><i class="bi bi-hourglass-split me-1"></i> Kebijakan Retensi</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.backup-restore.retention.update') }}">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="daily_days" class="form-label fw-semibold">Backup Harian (hari)</label>
                            <input type="number" id="daily_days" name="daily_days" min="1" max="3650" required value="{{ old('daily_days', $retention['daily_days']) }}" class="form-control">
                            <div class="form-text">Default 7 hari. Berlaku untuk backup terjadwal harian dan sinkronisasi jadwal.</div>
                        </div>
                        <div class="mb-3">
                            <label for="weekly_days" class="form-label fw-semibold">Backup Mingguan (hari)</label>
                            <input type="number" id="weekly_days" name="weekly_days" min="1" max="3650" required value="{{ old('weekly_days', $retention['weekly_days']) }}" class="form-control">
                            <div class="form-text">Default 28 hari (4 minggu).</div>
                        </div>
                        <div class="mb-3">
                            <label for="monthly_days" class="form-label fw-semibold">Backup Bulanan (hari)</label>
                            <input type="number" id="monthly_days" name="monthly_days" min="1" max="3650" required value="{{ old('monthly_days', $retention['monthly_days']) }}" class="form-control">
                            <div class="form-text">Default 365 hari (12 bulan).</div>
                        </div>
                        <div class="mb-4">
                            <label for="manual_days" class="form-label fw-semibold">Backup Manual (hari)</label>
                            <input type="number" id="manual_days" name="manual_days" min="0" max="3650" required value="{{ old('manual_days', $retention['manual_days']) }}" class="form-control">
                            <div class="form-text">Default 0 = backup manual tidak dihapus otomatis sampai dihapus manual atau ditandai protected.</div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i> Simpan Kebijakan Retensi</button>
                    </form>
                </div>
            </div>

            <div class="card sim-card mt-3">
                <div class="card-header fw-semibold"><i class="bi bi-play-circle me-1"></i> Jalankan Retensi Sekarang</div>
                <div class="card-body">
                    <p class="small text-muted">Menjalankan pembersihan berdasarkan kebijakan di atas. Penghapusan hanya dilakukan pada backup yang melewati masa retensi dan tidak dilindungi. Setiap penghapusan dicatat pada audit log.</p>
                    <form method="POST" action="{{ route('admin.backup-restore.retention.prune') }}" onsubmit="return confirm('Jalankan pembersihan retensi sekarang? Backup kedaluwarsa yang tidak protected akan dihapus permanen.');">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i> Jalankan Pembersihan Retensi</button>
                    </form>
                </div>
            </div>

            <div class="alert alert-secondary small mt-3" role="alert">
                <i class="bi bi-shield-lock me-1"></i>
                <strong>Aturan perlindungan:</strong> backup dengan tanda <em>Protected</em>, backup yang sedang dipakai proses restore aktif, dan backup valid terakhir tidak akan dihapus meskipun melewati masa retensi.
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card sim-card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-calendar2-week me-1"></i> Retensi per Jadwal</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Jadwal</th>
                                <th>Jenis</th>
                                <th>Frekuensi</th>
                                <th>Retensi</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($schedules as $schedule)
                                <tr>
                                    <td class="fw-semibold">{{ $schedule->name }}</td>
                                    <td class="small">{{ $schedule->backup_type?->label() ?? '-' }}</td>
                                    <td class="small">{{ $schedule->frequencyLabel() }}</td>
                                    <td class="small">{{ $schedule->retention_days }} hari</td>
                                    <td><span class="badge text-bg-{{ $schedule->is_active ? 'success' : 'secondary' }}">{{ $schedule->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">Belum ada jadwal backup.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card sim-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-semibold"><i class="bi bi-exclamation-triangle me-1"></i> Kandidat Backup Kedaluwarsa</span>
                    <span class="badge text-bg-light border">{{ $expiredCandidates->count() }} kandidat</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Nama</th>
                                <th>Jenis</th>
                                <th>Trigger</th>
                                <th>Selesai</th>
                                <th>Retensi</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($expiredCandidates as $candidate)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $candidate->backup_name }}</div>
                                        <div class="text-muted small">{{ $candidate->backup_uuid }}</div>
                                    </td>
                                    <td class="small">{{ $candidate->backup_type?->label() ?? '-' }}</td>
                                    <td class="small">{{ $candidate->trigger_type }}</td>
                                    <td class="small">{{ ($candidate->completed_at ?? $candidate->created_at)?->format('d-m-Y H:i') }}</td>
                                    <td class="small">{{ $candidate->retention_days ?? $candidate->schedule?->retention_days ?? $retention['manual_days'] }} hari</td>
                                    <td class="small">
                                        @if ($candidate->is_protected)
                                            <span class="badge text-bg-warning">Protected</span>
                                        @else
                                            <span class="badge text-bg-secondary">Dapat dihapus saat prune</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-3">Tidak ada backup yang melewati masa retensi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
