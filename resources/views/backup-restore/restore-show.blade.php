@extends('layouts.app')

@section('title', 'Tinjau Restore Backup')

@section('page-header')
    <x-page-header title="Tinjau Restore Backup" subtitle="Periksa manifest, checksum, kompatibilitas versi, dampak, dan ringkasan backup sebelum melakukan autentikasi ulang dan konfirmasi restore.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Backup & Restore', 'url' => route('admin.backup-restore.dashboard')],
                ['label' => 'Restore Data', 'url' => route('admin.backup-restore.restore.index')],
                ['label' => 'Tinjau Restore'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.backup-restore.restore.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('backup-restore._nav')

    <div class="alert alert-danger small" role="alert">
        <i class="bi bi-exclamation-octagon-fill me-1"></i>
        <strong>Restore bersifat destruktif terhadap data saat ini.</strong> Database dan/atau file aplikasi akan ditimpa dengan kondisi pada waktu backup. Data yang dibuat setelah tanggal backup akan hilang. Hanya Superadmin yang dapat melanjutkan.
    </div>

    @if ($activeRestore)
        <div class="alert alert-warning small" role="alert">
            <i class="bi bi-hourglass-split me-1"></i>
            Proses restore lain sedang berlangsung (backup #{{ $activeRestore->backup_record_id }}). Restore baru tidak dapat dijalankan sampai selesai.
        </div>
    @endif

    @if (! ($preflight['valid'] ?? false))
        <div class="alert alert-danger small" role="alert">
            <i class="bi bi-x-octagon-fill me-1"></i>
            <strong>Backup tidak lolos pemeriksaan pra-restore.</strong> {{ $preflight['error'] ?? 'Checksum, manifest, atau kompatibilitas tidak valid.' }} Restore ditolak.
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card sim-card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-archive me-1"></i> Ringkasan Backup</div>
                <div class="card-body">
                    <dl class="row mb-0 small">
                        <dt class="col-sm-4">Nama Backup</dt>
                        <dd class="col-sm-8 fw-semibold">{{ $record->backup_name }}</dd>
                        <dt class="col-sm-4">UUID</dt>
                        <dd class="col-sm-8"><code class="text-break">{{ $record->backup_uuid }}</code></dd>
                        <dt class="col-sm-4">Tanggal Backup</dt>
                        <dd class="col-sm-8">{{ ($record->completed_at ?? $record->created_at)?->format('d-m-Y H:i:s') }} WIB</dd>
                        <dt class="col-sm-4">Jenis</dt>
                        <dd class="col-sm-8">{{ $record->backup_type?->label() }} ({{ $record->backup_type?->value }})</dd>
                        <dt class="col-sm-4">Versi Aplikasi</dt>
                        <dd class="col-sm-8">{{ $record->application_version ?? '-' }}</dd>
                        <dt class="col-sm-4">Versi Database</dt>
                        <dd class="col-sm-8">{{ $record->database_version ?? '-' }}</dd>
                        <dt class="col-sm-4">Ukuran Arsip</dt>
                        <dd class="col-sm-8">{{ $record->humanSize() }}</dd>
                        <dt class="col-sm-4">Enkripsi</dt>
                        <dd class="col-sm-8">{{ $record->isEncrypted() ? 'AES-256-GCM (terenkripsi)' : 'Tidak terenkripsi' }}</dd>
                        <dt class="col-sm-4">Checksum SHA-256</dt>
                        <dd class="col-sm-8"><code class="text-break">{{ $record->checksum ?: ($record->checksum_sha256 ?? '-') }}</code></dd>
                        <dt class="col-sm-4">Status Verifikasi</dt>
                        <dd class="col-sm-8">
                            <span class="badge text-bg-{{ $record->verification_status?->badgeClass() ?? 'secondary' }}">{{ $record->verification_status?->label() ?? '-' }}</span>
                        </dd>
                        <dt class="col-sm-4">Lokasi</dt>
                        <dd class="col-sm-8 text-break">{{ $record->storage_disk }} / {{ $record->storage_path }}</dd>
                        <dt class="col-sm-4">Komponen</dt>
                        <dd class="col-sm-8">
                            @php $components = (array) data_get($manifest, 'components', data_get($record->metadata, 'components', [])); @endphp
                            @forelse ($components as $component)
                                <div class="mb-1">
                                    <span class="badge text-bg-light border">{{ $component['path'] ?? '-' }}</span>
                                    {{ number_format(((int) ($component['size'] ?? 0)) / 1048576, 2, ',', '.') }} MB
                                    <span class="text-muted">SHA-256 {{ \Illuminate\Support\Str::limit((string) ($component['sha256'] ?? '-'), 16) }}</span>
                                </div>
                            @empty
                                <span class="text-muted">Tidak ada data komponen.</span>
                            @endforelse
                        </dd>
                        <dt class="col-sm-4">Dampak Restore</dt>
                        <dd class="col-sm-8">
                            @if ($record->backup_type === \App\Modules\BackupRestore\Enums\BackupType::Full)
                                Seluruh database PostgreSQL dan file aplikasi pada storage terkonfigurasi akan ditimpa. Layanan masuk mode pemeliharaan selama proses.
                            @elseif ($record->backup_type === \App\Modules\BackupRestore\Enums\BackupType::File)
                                Seluruh file aplikasi pada storage terkonfigurasi akan ditimpa setelah ekstraksi terverifikasi ke area staging. Database PostgreSQL tidak diubah. Layanan masuk mode pemeliharaan selama proses.
                            @else
                                Seluruh database PostgreSQL akan ditimpa. File aplikasi tidak diubah. Layanan masuk mode pemeliharaan selama proses.
                            @endif
                        </dd>
                    </dl>
                </div>
            </div>

            @if (is_array($manifest))
                <div class="card sim-card">
                    <div class="card-header fw-semibold"><i class="bi bi-file-earmark-code me-1"></i> Ringkasan Manifest</div>
                    <div class="card-body small">
                        <dl class="row mb-0">
                            <dt class="col-sm-4">Skema</dt><dd class="col-sm-8">versi {{ $manifest['schema_version'] ?? '-' }}</dd>
                            <dt class="col-sm-4">Dibuat</dt><dd class="col-sm-8">{{ $manifest['created_at'] ?? '-' }}</dd>
                            <dt class="col-sm-4">Jenis (manifest)</dt><dd class="col-sm-8">{{ $manifest['backup_type'] ?? '-' }}</dd>
                            <dt class="col-sm-4">Versi Aplikasi</dt><dd class="col-sm-8">{{ $manifest['application_version'] ?? '-' }}</dd>
                            <dt class="col-sm-4">Versi Database</dt><dd class="col-sm-8">{{ $manifest['database_version'] ?? '-' }}</dd>
                            <dt class="col-sm-4">Enkripsi</dt><dd class="col-sm-8">{{ $manifest['encryption'] ?? '-' }}</dd>
                            <dt class="col-sm-4">Checksum Komponen</dt><dd class="col-sm-8"><code class="text-break">{{ $manifest['checksum'] ?? '-' }}</code></dd>
                            @if (isset($manifest['file_count']))
                                <dt class="col-sm-4">Jumlah File</dt><dd class="col-sm-8">{{ $manifest['file_count'] }}</dd>
                            @endif
                        </dl>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-5">
            <div class="card sim-card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-list-check me-1"></i> Pemeriksaan Pra-Restore</div>
                <div class="card-body">
                    <ul class="list-group list-group-flush small">
                        @foreach (($preflight['checks'] ?? []) as $key => $check)
                            <li class="list-group-item px-0 d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    <div class="fw-semibold">{{ $check['label'] ?? $key }}</div>
                                    <div class="text-muted">{{ $check['message'] ?? '' }}</div>
                                </div>
                                @if ($check['ok'] ?? false)
                                    <span class="badge text-bg-success"><i class="bi bi-check-lg"></i></span>
                                @else
                                    <span class="badge text-bg-danger"><i class="bi bi-x-lg"></i></span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <div class="card sim-card">
                <div class="card-header fw-semibold"><i class="bi bi-shield-lock me-1"></i> Autentikasi Ulang &amp; Konfirmasi</div>
                <div class="card-body">
                    @if ($hasPendingAuth)
                        <div class="alert alert-info small py-2">
                            <i class="bi bi-info-circle me-1"></i>
                            Otorisasi restore untuk backup ini masih berlaku pada sesi Anda.
                            <a href="{{ route('admin.backup-restore.restore.confirm', $record) }}" class="fw-semibold">Lanjutkan ke konfirmasi akhir</a>.
                        </div>
                    @endif

                    @if (! ($preflight['valid'] ?? false) || $activeRestore)
                        <button type="button" class="btn btn-danger w-100" disabled><i class="bi bi-slash-circle me-1"></i> Restore Tidak Tersedia</button>
                    @else
                        <form method="POST" action="{{ route('admin.backup-restore.restore.authorize', $record) }}">
                            @csrf
                            <div class="mb-3">
                                <label for="current_password" class="form-label fw-semibold">Password Anda Saat Ini</label>
                                <input type="password" id="current_password" name="current_password" required autocomplete="current-password" class="form-control @error('current_password') is-invalid @enderror">
                                <div class="form-text">Diperlukan sebagai autentikasi ulang. Password tidak disimpan pada riwayat restore.</div>
                                @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label for="target_environment" class="form-label fw-semibold">Target Environment</label>
                                <select id="target_environment" name="target_environment" class="form-select @error('target_environment') is-invalid @enderror">
                                    @foreach (($allowedEnvironments ?? ['production']) as $environment)
                                        <option value="{{ $environment }}" @selected(old('target_environment', $allowedEnvironments[0] ?? 'production') === $environment)>{{ $environment }}</option>
                                    @endforeach
                                </select>
                                <div class="form-text">Hanya environment yang diizinkan konfigurasi server yang dapat dipilih. Target restore divalidasi kembali oleh server.</div>
                                @error('target_environment')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label for="reason" class="form-label fw-semibold">Alasan Restore</label>
                                <textarea id="reason" name="reason" rows="3" required minlength="{{ $reasonMin }}" maxlength="1000" class="form-control @error('reason') is-invalid @enderror" placeholder="Jelaskan alasan dan insiden yang ditangani (minimal {{ $reasonMin }} karakter)">{{ old('reason') }}</textarea>
                                <div class="form-text">Minimal {{ $reasonMin }} karakter. Tersimpan pada riwayat restore dan audit log.</div>
                                @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="form-check mb-3">
                                <input type="checkbox" id="confirm_restore" name="confirm_restore" value="1" required class="form-check-input @error('confirm_restore') is-invalid @enderror">
                                <label for="confirm_restore" class="form-check-label small">
                                    Saya memahami bahwa restore akan menimpa database dan/atau file aplikasi serta menghilangkan seluruh data setelah tanggal backup. Saya berwenang melakukan tindakan ini.
                                </label>
                                @error('confirm_restore')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <button type="submit" class="btn btn-danger w-100"><i class="bi bi-shield-check me-1"></i> Verifikasi &amp; Lanjutkan</button>
                        </form>
                        <div class="small text-muted mt-2">
                            Tahapan: verifikasi checksum &amp; manifest → kompatibilitas versi → ringkasan &amp; konfirmasi → validasi pra-restore → safety backup → mode pemeliharaan → restore → verifikasi pasca-restore → layanan aktif kembali.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
