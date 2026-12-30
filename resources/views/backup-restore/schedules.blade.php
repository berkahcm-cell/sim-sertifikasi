@extends('layouts.app')

@section('title', 'Jadwal Backup Otomatis')

@section('page-header')
    <x-page-header title="Jadwal Backup Otomatis" subtitle="Kelola jadwal backup harian, mingguan, bulanan, dan akhir bulan dengan zona waktu Asia/Jakarta (WIB), retensi, enkripsi, verifikasi, notifikasi, dan pengiriman email.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Backup & Restore', 'url' => route('admin.backup-restore.dashboard')],
                ['label' => 'Jadwal Backup Otomatis'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @if (auth()->user()?->can('backup.view_history'))
                <a href="{{ route('admin.backup-restore.history.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-clock-history me-1"></i> Riwayat Backup</a>
            @endif
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('backup-restore._nav')

    <div class="alert alert-secondary small" role="alert">
        <i class="bi bi-clock me-1"></i>
        Semua waktu menggunakan zona <strong>Asia/Jakarta (WIB)</strong>. Jadwal dijalankan oleh <code>php artisan schedule:work</code> atau cron <code>* * * * * php artisan schedule:run</code> yang memanggil <code>backup:run-due</code> setiap menit. Pastikan layanan scheduler aktif pada server/Docker.
    </div>
    @if ($emailEnabled ?? false)
        <div class="alert alert-info small" role="alert">
            <i class="bi bi-envelope-check me-1"></i>
            Setiap backup yang berhasil (kecuali safety backup) dikirim otomatis ke email:
            <strong>{{ implode(', ', $emailRecipients ?? []) }}</strong>.
            @if (! ($emailAttach ?? true))
                Pengiriman lampiran arsip sedang dinonaktifkan.
            @endif
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card sim-card">
                <div class="card-header fw-semibold">
                    <i class="bi {{ $editing ? 'bi-pencil-square' : 'bi-plus-circle' }} me-1"></i>
                    {{ $editing ? 'Ubah Jadwal Backup' : 'Tambah Jadwal Backup' }}
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ $editing ? route('admin.backup-restore.schedules.update', $editing) : route('admin.backup-restore.schedules.store') }}">
                        @csrf
                        @if ($editing)
                            @method('PUT')
                        @endif

                        <div class="mb-3">
                            <label for="sched_name" class="form-label fw-semibold">Nama Jadwal</label>
                            <input type="text" id="sched_name" name="name" value="{{ old('name', $editing?->name) }}" maxlength="150" required class="form-control @error('name') is-invalid @enderror">
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label for="sched_type" class="form-label fw-semibold">Jenis Backup</label>
                                <select id="sched_type" name="backup_type" required class="form-select">
                                    @foreach ($typeOptions as $value => $label)
                                        <option value="{{ $value }}" @selected(old('backup_type', $editing?->backup_type?->value) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="sched_frequency" class="form-label fw-semibold">Frekuensi</label>
                                <select id="sched_frequency" name="frequency" required class="form-select">
                                    @foreach ($frequencyOptions as $value => $label)
                                        <option value="{{ $value }}" @selected(old('frequency', $editing?->frequency?->value) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label for="sched_time" class="form-label fw-semibold">Waktu Eksekusi (WIB)</label>
                                <input type="time" id="sched_time" name="execution_time" value="{{ old('execution_time', $editing ? substr((string) $editing->execution_time, 0, 5) : '01:00') }}" required class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label for="sched_dow" class="form-label fw-semibold">Hari (Mingguan)</label>
                                <select id="sched_dow" name="day_of_week" class="form-select">
                                    <option value="">-</option>
                                    @foreach ($dayOptions as $value => $label)
                                        <option value="{{ $value }}" @selected((string) old('day_of_week', $editing?->day_of_week) === (string) $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label for="sched_dom" class="form-label fw-semibold">Tanggal (Bulanan)</label>
                                <input type="number" id="sched_dom" name="day_of_month" min="1" max="31" value="{{ old('day_of_month', $editing?->day_of_month) }}" class="form-control" placeholder="1-31">
                                <div class="form-text">Untuk frekuensi Akhir Bulan, tanggal diabaikan (selalu dijalankan pada hari terakhir setiap bulan).</div>
                            </div>
                            <div class="col-md-6">
                                <label for="sched_retention" class="form-label fw-semibold">Retensi (hari)</label>
                                <input type="number" id="sched_retention" name="retention_days" min="1" max="3650" value="{{ old('retention_days', $editing?->retention_days ?? 7) }}" required class="form-control">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="sched_disk" class="form-label fw-semibold">Lokasi Penyimpanan</label>
                            <select id="sched_disk" name="storage_disk" required class="form-select">
                                @foreach ($diskOptions as $value => $label)
                                    <option value="{{ $value }}" @selected(old('storage_disk', $editing?->storage_disk ?? 'backups') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <input type="hidden" name="encryption_enabled" value="0">
                                <div class="form-check form-switch">
                                    <input type="checkbox" id="sched_enc" name="encryption_enabled" value="1" class="form-check-input" @checked(old('encryption_enabled', $editing?->encryption_enabled ?? false))>
                                    <label for="sched_enc" class="form-check-label small fw-semibold">Enkripsi AES-256-GCM</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <input type="hidden" name="verify_after" value="0">
                                <div class="form-check form-switch">
                                    <input type="checkbox" id="sched_verify" name="verify_after" value="1" class="form-check-input" @checked(old('verify_after', $editing?->verify_after ?? true))>
                                    <label for="sched_verify" class="form-check-label small fw-semibold">Verifikasi setelah backup</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <input type="hidden" name="notify_enabled" value="0">
                                <div class="form-check form-switch">
                                    <input type="checkbox" id="sched_notify" name="notify_enabled" value="1" class="form-check-input" @checked(old('notify_enabled', $editing?->notify_enabled ?? true))>
                                    <label for="sched_notify" class="form-check-label small fw-semibold">Kirim notifikasi</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <input type="hidden" name="is_active" value="0">
                                <div class="form-check form-switch">
                                    <input type="checkbox" id="sched_active" name="is_active" value="1" class="form-check-input" @checked(old('is_active', $editing?->is_active ?? true))>
                                    <label for="sched_active" class="form-check-label small fw-semibold">Aktif</label>
                                </div>
                            </div>
                        </div>

                        @if ($editing && $previewNextRun)
                            <div class="alert alert-info small py-2">
                                Perkiraan eksekusi berikutnya: <strong>{{ $previewNextRun->format('d-m-Y H:i') }} WIB</strong>
                            </div>
                        @endif

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i> {{ $editing ? 'Simpan Perubahan' : 'Tambah Jadwal' }}</button>
                            @if ($editing)
                                <a href="{{ route('admin.backup-restore.schedules.index') }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                            @endif
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card sim-card">
                <div class="card-header fw-semibold"><i class="bi bi-calendar2-week me-1"></i> Daftar Jadwal</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Jadwal</th>
                                <th>Jenis &amp; Retensi</th>
                                <th>Waktu</th>
                                <th>Status &amp; Eksekusi</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($schedules as $schedule)
                                @php $recent = $recentBySchedule[$schedule->id] ?? collect(); @endphp
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $schedule->name }}</div>
                                        <div class="small text-muted">{{ $schedule->frequencyLabel() }} &middot; {{ $diskOptions[$schedule->storage_disk] ?? $schedule->storage_disk }}</div>
                                    </td>
                                    <td class="small">
                                        {{ $schedule->backup_type?->label() ?? '-' }}
                                        <div class="text-muted">Retensi {{ $schedule->retention_days }} hari</div>
                                        <div>
                                            @if ($schedule->encryption_enabled)<span class="badge text-bg-dark">Encrypted</span>@endif
                                            @if ($schedule->verify_after)<span class="badge text-bg-success">Verify</span>@endif
                                            @if ($schedule->notify_enabled)<span class="badge text-bg-info">Notify</span>@endif
                                        </div>
                                    </td>
                                    <td class="small">
                                        <div>{{ $schedule->executionTimeLabel() }}</div>
                                        <div class="text-muted">Berikutnya: {{ $schedule->is_active ? ($schedule->next_run_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') ?? '-') : 'Nonaktif' }}</div>
                                        <div class="text-muted">Terakhir: {{ $schedule->last_run_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') ?? '-' }}</div>
                                    </td>
                                    <td class="small">
                                        <span class="badge text-bg-{{ $schedule->is_active ? 'success' : 'secondary' }}">{{ $schedule->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                        @forelse ($recent->take(3) as $item)
                                            <div class="text-muted mt-1">
                                                {{ $item->created_at?->format('d-m H:i') }}
                                                <span class="badge text-bg-{{ $item->status?->badgeClass() ?? 'secondary' }}">{{ $item->status?->label() ?? '-' }}</span>
                                            </div>
                                        @empty
                                            <div class="text-muted mt-1">Belum ada riwayat.</div>
                                        @endforelse
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-1">
                                            <a href="{{ route('admin.backup-restore.schedules.index', ['edit' => $schedule->id]) }}" class="btn btn-outline-primary btn-sm" title="Ubah"><i class="bi bi-pencil"></i></a>
                                            <form method="POST" action="{{ route('admin.backup-restore.schedules.toggle', $schedule) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-outline-secondary btn-sm" title="{{ $schedule->is_active ? 'Nonaktifkan' : 'Aktifkan' }}"><i class="bi {{ $schedule->is_active ? 'bi-pause-circle' : 'bi-play-circle' }}"></i></button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.backup-restore.schedules.run', $schedule) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-outline-success btn-sm" title="Jalankan sekarang"><i class="bi bi-lightning-charge"></i></button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.backup-restore.schedules.destroy', $schedule) }}" onsubmit="return confirm('Hapus jadwal backup ini? Riwayat backup yang sudah dibuat tidak terhapus.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada jadwal backup.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
