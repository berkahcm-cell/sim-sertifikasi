@extends('layouts.app')

@section('title', 'Pengaturan Penyimpanan Backup')

@section('page-header')
    <x-page-header title="Pengaturan Penyimpanan Backup" subtitle="Lokasi penyimpanan lokal privat, external/object storage S3-compatible, status koneksi, kapasitas, serta rekomendasi salinan off-server.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Backup & Restore', 'url' => route('admin.backup-restore.dashboard')],
                ['label' => 'Penyimpanan Backup'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <span class="badge text-bg-light border">Total {{ $aggregate['total_backups'] }} backup &middot; {{ number_format($aggregate['total_size'] / 1048576, 2, ',', '.') }} MB</span>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('backup-restore._nav')

    <div class="alert alert-warning small" role="alert">
        <i class="bi bi-cloud-arrow-up me-1"></i>
        <strong>Rekomendasi salinan off-server:</strong> {{ $recommendedNote }}
        Kredensial storage eksternal hanya diatur melalui environment server (S3-compatible endpoint, bucket, key, secret) dan tidak disimpan pada database atau ditampilkan di layar ini.
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card sim-card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-hdd-stack me-1"></i> Status Lokasi Penyimpanan</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Lokasi</th>
                                <th>Status Koneksi</th>
                                <th>Jumlah / Ukuran</th>
                                <th>Kapasitas</th>
                                <th>Backup Terakhir</th>
                                <th>Uji</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($disks as $disk => $info)
                                @php $status = $info['status']; $stats = $info['stats']; @endphp
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $info['label'] }}</div>
                                        <code class="small">{{ $disk }}</code>
                                        @if ($disk === ($settings['default_disk'] ?? ''))<span class="badge text-bg-primary">Default</span>@endif
                                        <div class="text-muted small text-break">{{ $info['location'] }}</div>
                                    </td>
                                    <td>
                                        @if (! $status['configured'])
                                            <span class="badge text-bg-secondary">Belum dikonfigurasi</span>
                                        @elseif ($status['connected'])
                                            <span class="badge text-bg-success">Terhubung</span>
                                        @else
                                            <span class="badge text-bg-danger">Gagal / Hampir penuh</span>
                                        @endif
                                        <div class="text-muted small text-break">{{ $status['message'] }}</div>
                                    </td>
                                    <td class="small">
                                        {{ $stats['total_backups'] }} backup
                                        <div class="text-muted">{{ number_format($stats['total_size'] / 1048576, 2, ',', '.') }} MB</div>
                                    </td>
                                    <td class="small">
                                        @if ($status['free_bytes'] !== null)
                                            <div>Sisa: {{ number_format($status['free_bytes'] / 1073741824, 2, ',', '.') }} GB</div>
                                            <div class="text-muted">Total: {{ number_format(($status['total_bytes'] ?? 0) / 1073741824, 2, ',', '.') }} GB</div>
                                            <div class="text-muted">Terpakai: {{ $status['usage_percent'] !== null ? number_format($status['usage_percent'], 1, ',', '.') . '%' : '-' }}</div>
                                            @if ($stats['near_full'])
                                                <span class="badge text-bg-warning">Hampir penuh</span>
                                            @endif
                                        @else
                                            <span class="text-muted">Tidak diketahui (storage eksternal)</span>
                                        @endif
                                    </td>
                                    <td class="small">{{ $stats['last_backup_at'] ? \Illuminate\Support\Carbon::parse($stats['last_backup_at'])->format('d-m-Y H:i') : '-' }}</td>
                                    <td>
                                        <form method="POST" action="{{ route('admin.backup-restore.storage.test') }}">
                                            @csrf
                                            <input type="hidden" name="disk" value="{{ $disk }}">
                                            <button type="submit" class="btn btn-outline-primary btn-sm"><i class="bi bi-plug me-1"></i> Uji</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card sim-card">
                <div class="card-header fw-semibold"><i class="bi bi-info-circle me-1"></i> Ketentuan Penyimpanan</div>
                <div class="card-body small">
                    <ul class="mb-0 ps-3">
                        <li>Penyimpanan lokal default berada di <code>storage/app/backups</code>, di luar direktori <code>public</code>, dan tidak dapat diakses langsung melalui web.</li>
                        <li>Pada Docker, direktori tersebut harus berada pada volume persisten (bukan hanya di dalam container) agar arsip tidak hilang saat container dibuat ulang.</li>
                        <li>Storage eksternal/object memakai adapter S3-compatible Laravel Filesystem. Isi kredensial dan endpoint melalui environment, lalu uji koneksi.</li>
                        <li>Jika kapasitas hampir penuh atau sisa ruang di bawah batas minimum, backup baru ditolak dan notifikasi dikirim ke pengguna dengan izin <code>backup.view</code>.</li>
                        <li>Simpan salinan arsip terenkripsi di server/lokasi terpisah untuk mitigasi kehilangan server atau storage.</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card sim-card">
                <div class="card-header fw-semibold"><i class="bi bi-sliders me-1"></i> Preferensi Penyimpanan</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.backup-restore.storage.update') }}">
                        @csrf
                        @method('PUT')
                        <div class="mb-3">
                            <label for="default_disk" class="form-label fw-semibold">Lokasi Default Backup Baru</label>
                            <select id="default_disk" name="default_disk" required class="form-select">
                                @foreach ($disks as $disk => $info)
                                    <option value="{{ $disk }}" @selected(old('default_disk', $settings['default_disk'] ?? 'backups') === $disk)>{{ $info['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="capacity_warning_percent" class="form-label fw-semibold">Ambang Peringatan Kapasitas (%)</label>
                            <input type="number" id="capacity_warning_percent" name="capacity_warning_percent" min="50" max="99" required value="{{ old('capacity_warning_percent', $settings['capacity_warning_percent'] ?? 85) }}" class="form-control">
                            <div class="form-text">Notifikasi dikirim saat penggunaan kapasitas mencapai ambang ini.</div>
                        </div>
                        <input type="hidden" name="encryption_default" value="0">
                        <div class="form-check form-switch mb-2">
                            <input type="checkbox" id="encryption_default" name="encryption_default" value="1" class="form-check-input" @checked(old('encryption_default', $settings['encryption_default'] ?? false))>
                            <label for="encryption_default" class="form-check-label fw-semibold">Enkripsi AES-256-GCM secara default</label>
                        </div>
                        <div class="form-text mb-3">Memerlukan <code>BACKUP_ENCRYPTION_KEY</code> pada environment server. Kunci tidak pernah ditampilkan atau disimpan di database.</div>
                        <input type="hidden" name="verify_after_default" value="0">
                        <div class="form-check form-switch mb-3">
                            <input type="checkbox" id="verify_after_default" name="verify_after_default" value="1" class="form-check-input" @checked(old('verify_after_default', $settings['verify_after_default'] ?? true))>
                            <label for="verify_after_default" class="form-check-label fw-semibold">Verifikasi setelah backup secara default</label>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i> Simpan Pengaturan</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
