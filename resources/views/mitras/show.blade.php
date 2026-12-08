@extends('layouts.app')

@section('title', 'Detail Mitra')

@section('page-header')
    <x-page-header :title="$mitra->name" :subtitle="'Kode '.$mitra->code.' - '.($mitra->institution_type ?: 'Jenis lembaga belum diisi')">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Manajemen Mitra', 'url' => route('mitras.index')],
                ['label' => $mitra->name],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @can('update', $mitra)
                <a href="{{ route('mitras.edit', $mitra) }}" class="btn btn-primary">
                    <i class="bi bi-pencil me-1"></i> Edit Mitra
                </a>
            @endcan
            <a href="{{ route('mitras.documents.index', $mitra) }}" class="btn btn-outline-secondary">
                <i class="bi bi-folder2-open me-1"></i> Dokumen
            </a>
            <a href="{{ route('mitras.activity', $mitra) }}" class="btn btn-outline-secondary">
                <i class="bi bi-clock-history me-1"></i> Riwayat
            </a>
            <a href="{{ route('mitras.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @php
        $user = auth()->user();
        $transitions = collect($allowedTransitions)
            ->filter(fn ($target) => $user->can('transition', [$mitra, $target]))
            ->values();
        $canManageDocuments = $user->can('manageDocuments', $mitra);
        $canManageAdminUsers = $user->can('manageAdminUsers', $mitra);
        $canCreateTuk = $user->can('update', $mitra)
            && $user->can('create', \App\Modules\TUKManagement\Models\Tuk::class);
        $documentStatus = fn ($document) => \App\Enums\DocumentStatus::tryFrom((string) ($document->metadata['verification_status'] ?? 'pending'))
            ?? \App\Enums\DocumentStatus::Pending;
    @endphp

    <div class="row g-3 mb-3">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="text-muted small">Status Mitra</div>
                    <div class="fs-5 fw-semibold mt-1"><x-mitra-status :status="$mitra->status" /></div>
                    <div class="small text-muted mt-2">Status tidak berubah otomatis berdasarkan tanggal.</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="text-muted small">TUK Terhubung</div>
                    <div class="fs-6 fw-semibold mt-1">{{ $mitra->tuk?->name ?? 'TUK belum terdaftar' }}</div>
                    <div class="small text-muted mt-2">{{ $mitra->tuk?->code ?? 'Satu mitra maksimal satu TUK.' }}</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="text-muted small">Peserta</div>
                    <div class="fs-4 fw-bold mt-1">{{ $participantCount }}</div>
                    <div class="small text-muted mt-2">{{ $registrationCount }} pendaftaran tercatat.</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="text-muted small">Sertifikat</div>
                    <div class="fs-4 fw-bold mt-1">{{ $certificateCount }}</div>
                    <div class="small text-muted mt-2">Hanya data mitra ini.</div>
                </div>
            </div>
        </div>
    </div>

    <ul class="nav nav-tabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-profil" type="button" role="tab">Profil Lembaga</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-kerja-sama" type="button" role="tab">Kerja Sama &amp; TUK</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-dokumen" type="button" role="tab">Dokumen</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-akun" type="button" role="tab">Akun Admin Mitra</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-peserta" type="button" role="tab">Ringkasan Peserta</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-riwayat" type="button" role="tab">Riwayat Perubahan</button>
        </li>
    </ul>

    <div class="tab-content card sim-card border-top-0 rounded-top-0">
        <div class="tab-pane fade show active p-3" id="tab-profil" role="tabpanel">
            <div class="row g-4">
                <div class="col-12 col-lg-6">
                    <h2 class="h6 text-uppercase text-muted border-bottom pb-2">Identitas</h2>
                    <dl class="row mb-0 small">
                        <dt class="col-sm-4">Kode Mitra</dt><dd class="col-sm-8 font-monospace">{{ $mitra->code }}</dd>
                        <dt class="col-sm-4">Nama Mitra</dt><dd class="col-sm-8">{{ $mitra->name }}</dd>
                        <dt class="col-sm-4">Nama Legal</dt><dd class="col-sm-8">{{ $mitra->legal_name ?: '-' }}</dd>
                        <dt class="col-sm-4">Jenis Lembaga</dt><dd class="col-sm-8">{{ $mitra->institution_type ?: '-' }}</dd>
                        <dt class="col-sm-4">Website</dt>
                        <dd class="col-sm-8">
                            @if ($mitra->website)
                                <a href="{{ $mitra->website }}" target="_blank" rel="noopener noreferrer">{{ $mitra->website }}</a>
                            @else
                                -
                            @endif
                        </dd>
                        <dt class="col-sm-4">Dibuat</dt><dd class="col-sm-8">{{ $mitra->created_at?->format('d-m-Y H:i') }}</dd>
                        <dt class="col-sm-4">Diperbarui</dt><dd class="col-sm-8">{{ $mitra->updated_at?->format('d-m-Y H:i') }}</dd>
                    </dl>
                </div>
                <div class="col-12 col-lg-6">
                    <h2 class="h6 text-uppercase text-muted border-bottom pb-2">Alamat</h2>
                    <dl class="row mb-0 small">
                        <dt class="col-sm-4">Alamat</dt><dd class="col-sm-8">{{ $mitra->address ?: '-' }}</dd>
                        <dt class="col-sm-4">Provinsi</dt><dd class="col-sm-8">{{ $mitra->province ?: '-' }}</dd>
                        <dt class="col-sm-4">Kabupaten/Kota</dt><dd class="col-sm-8">{{ $mitra->city ?: '-' }}</dd>
                        <dt class="col-sm-4">Kecamatan</dt><dd class="col-sm-8">{{ $mitra->district ?: '-' }}</dd>
                        <dt class="col-sm-4">Kelurahan/Desa</dt><dd class="col-sm-8">{{ $mitra->village ?: '-' }}</dd>
                        <dt class="col-sm-4">Kode Pos</dt><dd class="col-sm-8">{{ $mitra->postal_code ?: '-' }}</dd>
                    </dl>
                </div>
                <div class="col-12 col-lg-6">
                    <h2 class="h6 text-uppercase text-muted border-bottom pb-2">Kontak dan PIC</h2>
                    <dl class="row mb-0 small">
                        <dt class="col-sm-4">Telepon</dt><dd class="col-sm-8">{{ $mitra->phone ?: '-' }}</dd>
                        <dt class="col-sm-4">Email</dt><dd class="col-sm-8">{{ $mitra->email ?: '-' }}</dd>
                        <dt class="col-sm-4">Nama PIC</dt><dd class="col-sm-8">{{ $mitra->contact_person ?: '-' }}</dd>
                        <dt class="col-sm-4">Jabatan PIC</dt><dd class="col-sm-8">{{ $mitra->contact_position ?: '-' }}</dd>
                        <dt class="col-sm-4">Telepon PIC</dt><dd class="col-sm-8">{{ $mitra->contact_phone ?: '-' }}</dd>
                        <dt class="col-sm-4">Email PIC</dt><dd class="col-sm-8">{{ $mitra->contact_email ?: '-' }}</dd>
                    </dl>
                </div>
                <div class="col-12 col-lg-6">
                    <h2 class="h6 text-uppercase text-muted border-bottom pb-2">Pimpinan dan Legalitas</h2>
                    <dl class="row mb-0 small">
                        <dt class="col-sm-4">Nama Pimpinan</dt><dd class="col-sm-8">{{ $mitra->leader_name ?: '-' }}</dd>
                        <dt class="col-sm-4">Jabatan Pimpinan</dt><dd class="col-sm-8">{{ $mitra->leader_position ?: '-' }}</dd>
                        <dt class="col-sm-4">Nomor Legalitas</dt><dd class="col-sm-8">{{ $mitra->legal_number ?: '-' }}</dd>
                        <dt class="col-sm-4">Tanggal Legalitas</dt><dd class="col-sm-8">{{ $mitra->legal_date?->format('d-m-Y') ?? '-' }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="tab-pane fade p-3" id="tab-kerja-sama" role="tabpanel">
            <div class="row g-4">
                <div class="col-12 col-lg-6">
                    <h2 class="h6 text-uppercase text-muted border-bottom pb-2">Status Kerja Sama</h2>
                    <dl class="row mb-0 small">
                        <dt class="col-sm-5">Status Saat Ini</dt><dd class="col-sm-7"><x-mitra-status :status="$mitra->status" /></dd>
                        <dt class="col-sm-5">Mulai Kerja Sama</dt><dd class="col-sm-7">{{ $mitra->cooperation_started_at?->format('d-m-Y') ?? '-' }}</dd>
                        <dt class="col-sm-5">Akhir Kerja Sama</dt><dd class="col-sm-7">{{ $mitra->cooperation_ended_at?->format('d-m-Y') ?? '-' }}</dd>
                        <dt class="col-sm-5">Catatan</dt><dd class="col-sm-7">{{ $mitra->notes ?: '-' }}</dd>
                    </dl>
                    <div class="alert alert-info small mt-3 mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        Tanggal akhir kerja sama tidak otomatis mengubah status. Status hanya berubah melalui alur verifikasi resmi.
                    </div>

                    @if ($transitions->isNotEmpty())
                        <form method="POST" action="{{ route('mitras.status', $mitra) }}" class="mt-3">
                            @csrf
                            @method('PATCH')
                            <div class="mb-2">
                                <label for="status_transition" class="form-label fw-semibold small">Ubah Status</label>
                                <select class="form-select" id="status_transition" name="status" required>
                                    @foreach ($transitions as $target)
                                        <option value="{{ $target->value }}">{{ $target->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-2">
                                <label for="status_reason" class="form-label fw-semibold small">Alasan</label>
                                <textarea class="form-control" id="status_reason" name="reason" rows="2" maxlength="1000"
                                          placeholder="Wajib untuk status ditangguhkan, ditolak, atau nonaktif."></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm"
                                    onclick="return confirm('Ubah status mitra ini? Riwayat operasional tetap tersimpan.');">
                                <i class="bi bi-arrow-repeat me-1"></i> Simpan Status
                            </button>
                        </form>
                    @else
                        <p class="small text-muted mt-3 mb-0">Tidak ada transisi status yang tersedia untuk akun Anda.</p>
                    @endif
                </div>

                <div class="col-12 col-lg-6">
                    <h2 class="h6 text-uppercase text-muted border-bottom pb-2">TUK Terkait</h2>
                    @if ($mitra->tuk)
                        <dl class="row mb-0 small">
                            <dt class="col-sm-4">Kode TUK</dt><dd class="col-sm-8 font-monospace">{{ $mitra->tuk->code }}</dd>
                            <dt class="col-sm-4">Nama TUK</dt><dd class="col-sm-8">{{ $mitra->tuk->name }}</dd>
                            <dt class="col-sm-4">Alamat</dt><dd class="col-sm-8">{{ $mitra->tuk->address ?: '-' }}</dd>
                            <dt class="col-sm-4">Kota</dt><dd class="col-sm-8">{{ $mitra->tuk->city ?: '-' }}</dd>
                            <dt class="col-sm-4">Status</dt>
                            <dd class="col-sm-8">
                                <span class="badge rounded-pill text-bg-{{ $mitra->tuk->is_active ? 'success' : 'secondary' }}">
                                    {{ $mitra->tuk->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </dd>
                        </dl>
                    @else
                        <div class="alert alert-warning small">
                            <i class="bi bi-exclamation-triangle me-1"></i> TUK belum terdaftar untuk mitra ini.
                        </div>

                        @if ($canCreateTuk)
                            <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse"
                                    data-bs-target="#form-tuk" aria-expanded="false" aria-controls="form-tuk">
                                <i class="bi bi-plus-circle me-1"></i> Buat dan Hubungkan TUK
                            </button>

                            <div class="collapse mt-3" id="form-tuk">
                                <form method="POST" action="{{ route('mitras.tuk.store', $mitra) }}" class="border rounded p-3">
                                    @csrf
                                    <div class="row g-2">
                                        <div class="col-md-5">
                                            <label for="tuk_code" class="form-label small fw-semibold">Kode TUK <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control form-control-sm @error('code') is-invalid @enderror"
                                                   id="tuk_code" name="code" value="{{ old('code') }}" required maxlength="50">
                                            @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                        <div class="col-md-7">
                                            <label for="tuk_name" class="form-label small fw-semibold">Nama TUK <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control form-control-sm @error('name') is-invalid @enderror"
                                                   id="tuk_name" name="name" value="{{ old('name') }}" required maxlength="255">
                                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                        <div class="col-12">
                                            <label for="tuk_address" class="form-label small fw-semibold">Alamat</label>
                                            <input type="text" class="form-control form-control-sm" id="tuk_address" name="address"
                                                   value="{{ old('address', $mitra->address) }}" maxlength="1000">
                                        </div>
                                        <div class="col-md-4">
                                            <label for="tuk_city" class="form-label small fw-semibold">Kabupaten/Kota</label>
                                            <input type="text" class="form-control form-control-sm" id="tuk_city" name="city"
                                                   value="{{ old('city', $mitra->city) }}" maxlength="100">
                                        </div>
                                        <div class="col-md-4">
                                            <label for="tuk_province" class="form-label small fw-semibold">Provinsi</label>
                                            <input type="text" class="form-control form-control-sm" id="tuk_province" name="province"
                                                   value="{{ old('province', $mitra->province) }}" maxlength="100">
                                        </div>
                                        <div class="col-md-4">
                                            <label for="tuk_postal_code" class="form-label small fw-semibold">Kode Pos</label>
                                            <input type="text" class="form-control form-control-sm" id="tuk_postal_code" name="postal_code"
                                                   value="{{ old('postal_code', $mitra->postal_code) }}" maxlength="10">
                                        </div>
                                        <div class="col-md-4">
                                            <label for="tuk_phone" class="form-label small fw-semibold">Telepon</label>
                                            <input type="text" class="form-control form-control-sm" id="tuk_phone" name="phone"
                                                   value="{{ old('phone', $mitra->phone) }}" maxlength="30">
                                        </div>
                                        <div class="col-md-4">
                                            <label for="tuk_email" class="form-label small fw-semibold">Email</label>
                                            <input type="email" class="form-control form-control-sm" id="tuk_email" name="email"
                                                   value="{{ old('email', $mitra->email) }}" maxlength="150">
                                        </div>
                                        <div class="col-md-4">
                                            <label for="tuk_capacity" class="form-label small fw-semibold">Kapasitas</label>
                                            <input type="number" class="form-control form-control-sm" id="tuk_capacity" name="capacity"
                                                   value="{{ old('capacity') }}" min="1" max="10000">
                                        </div>
                                        <div class="col-md-8">
                                            <label for="tuk_contact_person" class="form-label small fw-semibold">Penanggung Jawab</label>
                                            <input type="text" class="form-control form-control-sm" id="tuk_contact_person" name="contact_person"
                                                   value="{{ old('contact_person', $mitra->contact_person) }}" maxlength="150">
                                        </div>
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-sm btn-primary">
                                                <i class="bi bi-save me-1"></i> Simpan TUK
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>

        <div class="tab-pane fade p-3" id="tab-dokumen" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="small text-muted">{{ $documents->count() }} dokumen tersimpan pada penyimpanan privat.</span>
                <a href="{{ route('mitras.documents.index', $mitra) }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-folder2-open me-1"></i> Kelola Dokumen
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Jenis</th>
                            <th>Nama File</th>
                            <th>Status Verifikasi</th>
                            <th>Diunggah</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($documents->take(5) as $document)
                            @php $status = $documentStatus($document); @endphp
                            <tr>
                                <td class="small">{{ \App\Enums\MitraDocumentType::labelFor($document->category) }}</td>
                                <td class="small">{{ $document->original_name }}</td>
                                <td><span class="badge rounded-pill text-bg-{{ $status->badgeClass() }}">{{ $status->label() }}</span></td>
                                <td class="small text-muted">{{ $document->created_at?->format('d-m-Y H:i') }}</td>
                                <td class="text-end">
                                    <a href="{{ route('mitras.documents.download', [$mitra, $document->id]) }}"
                                       class="btn btn-sm btn-outline-secondary" title="Unduh">
                                        <i class="bi bi-download"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Data dokumen belum tersedia.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade p-3" id="tab-akun" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="small text-muted">{{ $adminUsers->count() }} akun Admin Mitra terhubung.</span>
                @if ($canManageAdminUsers)
                    <a href="{{ route('mitras.admin-users.index', $mitra) }}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-people me-1"></i> Kelola Akun
                    </a>
                @endif
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th>Terakhir Login</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($adminUsers as $adminUser)
                            <tr>
                                <td class="small fw-semibold">{{ $adminUser->name }}</td>
                                <td class="small">{{ $adminUser->email }}</td>
                                <td>
                                    <span class="badge rounded-pill text-bg-{{ $adminUser->is_active ? 'success' : 'secondary' }}">
                                        {{ $adminUser->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="small text-muted">
                                    {{ $adminUser->last_login_at?->format('d-m-Y H:i') ?? 'Belum pernah' }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">Belum ada akun Admin Mitra.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade p-3" id="tab-peserta" role="tabpanel">
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <div class="border rounded p-3 h-100">
                        <div class="text-muted small">Jumlah Peserta</div>
                        <div class="fs-4 fw-bold">{{ $participantCount }}</div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="border rounded p-3 h-100">
                        <div class="text-muted small">Jumlah Pendaftaran</div>
                        <div class="fs-4 fw-bold">{{ $registrationCount }}</div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="border rounded p-3 h-100">
                        <div class="text-muted small">Sertifikat Terbit</div>
                        <div class="fs-4 fw-bold">{{ $certificateCount }}</div>
                    </div>
                </div>
            </div>
            <p class="small text-muted mt-3 mb-0">
                <i class="bi bi-shield-check me-1"></i>
                Ringkasan hanya menghitung data dengan <code>mitra_id</code> ini. Data peserta lintas mitra tidak ditampilkan.
            </p>
        </div>

        <div class="tab-pane fade p-3" id="tab-riwayat" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="small text-muted">Maksimal 10 aktivitas terbaru.</span>
                <a href="{{ route('mitras.activity', $mitra) }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-clock-history me-1"></i> Lihat Semua
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr><th>Waktu</th><th>Aksi</th><th>Aktor</th><th>Ringkasan</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($activities as $activity)
                            <tr>
                                <td class="small text-muted">{{ $activity->created_at?->format('d-m-Y H:i') }}</td>
                                <td class="small font-monospace">{{ $activity->action }}</td>
                                <td class="small">{{ $activity->actor_name ?: 'Sistem' }}</td>
                                <td class="small">{{ $activity->summary }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">Riwayat perubahan belum tersedia.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
