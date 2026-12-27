@extends('layouts.app')

@section('title', 'Buat Backup Baru')

@section('page-header')
    <x-page-header title="Buat Backup Baru" subtitle="Buat backup database PostgreSQL, file aplikasi, atau full backup dalam satu paket konsisten dengan manifest dan checksum SHA-256.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Backup & Restore', 'url' => route('admin.backup-restore.dashboard')],
                ['label' => 'Buat Backup Baru'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    @include('backup-restore._nav')

    @if (! $encryptionAvailable)
        <div class="alert alert-warning small" role="alert">
            <i class="bi bi-key-fill me-1"></i>
            <strong>BACKUP_ENCRYPTION_KEY belum dikonfigurasi.</strong> Opsi enkripsi AES-256-GCM tidak tersedia sampai kunci 32 byte diatur pada environment server. Backup tanpa enkripsi tetap memiliki checksum integritas, namun checksum bukan enkripsi.
        </div>
    @endif

    <form method="POST" action="{{ route('admin.backup-restore.store') }}" id="backup-create-form">
        @csrf
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card sim-card mb-3">
                    <div class="card-header fw-semibold"><i class="bi bi-archive me-1"></i> Informasi Backup</div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="backup_name" class="form-label fw-semibold">Nama Backup <span class="text-muted fw-normal">(opsional)</span></label>
                            <input type="text" id="backup_name" name="backup_name" value="{{ old('backup_name') }}" maxlength="150" class="form-control @error('backup_name') is-invalid @enderror" placeholder="Contoh: Backup sebelum migrasi data">
                            @error('backup_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Jenis Backup</label>
                            <div class="row g-2">
                                @foreach ($typeOptions as $value => $label)
                                    @php
                                        $typeEnum = \App\Modules\BackupRestore\Enums\BackupType::tryFrom($value);
                                        $checked = old('backup_type', $selectedType) === $value;
                                    @endphp
                                    <div class="col-md-4">
                                        <label class="border rounded p-2 d-block h-100 {{ $checked ? 'border-primary bg-primary-subtle' : '' }}" style="cursor:pointer;">
                                            <input type="radio" name="backup_type" value="{{ $value }}" class="form-check-input me-1" @checked($checked) required>
                                            <span class="fw-semibold">{{ $label }}</span>
                                            <span class="d-block small text-muted mt-1">{{ $typeEnum?->description() }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                            @error('backup_type')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-0">
                            <label for="description" class="form-label fw-semibold">Deskripsi <span class="text-muted fw-normal">(opsional)</span></label>
                            <textarea id="description" name="description" rows="3" maxlength="1000" class="form-control @error('description') is-invalid @enderror" placeholder="Tujuan atau catatan perubahan sebelum backup">{{ old('description') }}</textarea>
                            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                <div class="card sim-card">
                    <div class="card-header fw-semibold"><i class="bi bi-hdd-stack me-1"></i> Lokasi Penyimpanan</div>
                    <div class="card-body">
                        @foreach ($diskOptions as $disk => $info)
                            <div class="form-check border rounded p-2 mb-2 {{ old('storage_disk', $storageSettings['default_disk'] ?? 'backups') === $disk ? 'border-primary bg-primary-subtle' : '' }}">
                                <input type="radio" id="disk-{{ $disk }}" name="storage_disk" value="{{ $disk }}" class="form-check-input ms-0 me-2"
                                    @checked(old('storage_disk', $storageSettings['default_disk'] ?? 'backups') === $disk)
                                    @disabled(! $info['configured']) required>
                                <label for="disk-{{ $disk }}" class="form-check-label fw-semibold">{{ $info['label'] }}</label>
                                @if ($info['configured'])
                                    <span class="badge text-bg-success ms-1">Siap</span>
                                @else
                                    <span class="badge text-bg-secondary ms-1">Belum dikonfigurasi</span>
                                @endif
                                <div class="small text-muted">{{ $info['status']['message'] }} &middot; {{ $info['status']['path'] }}</div>
                                @if ($disk === 'backups')
                                    <div class="small text-success"><i class="bi bi-shield-lock me-1"></i>Direktori privat di luar public, disarankan menyalin arsip ke lokasi terpisah secara berkala.</div>
                                @endif
                            </div>
                        @endforeach
                        @error('storage_disk')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card sim-card mb-3">
                    <div class="card-header fw-semibold"><i class="bi bi-gear me-1"></i> Opsi Backup</div>
                    <div class="card-body">
                        <input type="hidden" name="encrypt" value="0">
                        <div class="form-check form-switch mb-2">
                            <input type="checkbox" id="encrypt" name="encrypt" value="1" class="form-check-input" @checked(old('encrypt', $storageSettings['encryption_default'] ?? false) && $encryptionAvailable) @disabled(! $encryptionAvailable)>
                            <label for="encrypt" class="form-check-label fw-semibold">Enkripsi AES-256-GCM</label>
                        </div>
                        <div class="small text-muted mb-3">Kunci enkripsi dibaca dari environment server dan tidak disimpan bersama arsip.</div>

                        <input type="hidden" name="verify_after" value="0">
                        <div class="form-check form-switch mb-2">
                            <input type="checkbox" id="verify_after" name="verify_after" value="1" class="form-check-input" @checked(old('verify_after', $storageSettings['verify_after_default'] ?? true))>
                            <label for="verify_after" class="form-check-label fw-semibold">Verifikasi setelah backup</label>
                        </div>
                        <div class="small text-muted mb-3">Menghitung ulang checksum SHA-256 arsip, manifest, dan setiap komponen sebelum status menjadi Verified.</div>

                        @if ($queueAvailable)
                            <input type="hidden" name="queue" value="0">
                            <div class="form-check form-switch mb-2">
                                <input type="checkbox" id="queue" name="queue" value="1" class="form-check-input" @checked(old('queue'))>
                                <label for="queue" class="form-check-label fw-semibold">Jalankan melalui queue worker</label>
                            </div>
                            <div class="small text-muted">Backup besar otomatis menggunakan queue bila ukuran melebihi ambang batas konfigurasi.</div>
                        @else
                            <div class="alert alert-light border small mb-0">Queue worker tidak terdeteksi (<code>QUEUE_CONNECTION=sync</code>). Backup dijalankan langsung pada request ini.</div>
                        @endif
                    </div>
                </div>

                <div class="card sim-card mb-3">
                    <div class="card-header fw-semibold"><i class="bi bi-info-circle me-1"></i> Alur Proses</div>
                    <div class="card-body small">
                        <ol class="ps-3 mb-0">
                            <li>Validasi akses, lokasi penyimpanan, kapasitas, dan kunci enkripsi.</li>
                            <li>Eksekusi <code>pg_dump</code> format custom dan/atau arsip file aplikasi sesuai jenis backup.</li>
                            <li>Pembuatan <code>manifest.json</code> berisi UUID, waktu, versi aplikasi, versi PostgreSQL, daftar komponen, dan checksum SHA-256.</li>
                            <li>Pembungkusan paket ZIP, enkripsi opsional, unggah ke penyimpanan, dan penulisan manifest pendamping.</li>
                            <li>Verifikasi integritas, pembaruan metadata, pencatatan audit log, dan notifikasi.</li>
                        </ol>
                    </div>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-play-fill me-1"></i> Jalankan Backup</button>
                    <a href="{{ route('admin.backup-restore.dashboard') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </div>
        </div>
    </form>
@endsection
