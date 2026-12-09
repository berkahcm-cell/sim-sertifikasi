@extends('layouts.app')

@section('title', 'Detail Asesor')

@section('page-header')
    <x-page-header :title="$assessor->displayName()" :subtitle="'Registrasi '.$assessor->registration_number.' - '.($assessor->mitra?->name ?? 'Tanpa mitra')">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Manajemen Asesor', 'url' => route('assessors.index')],
                ['label' => $assessor->name],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @can('update', $assessor)
                <a href="{{ route('assessors.edit', $assessor) }}" class="btn btn-primary">
                    <i class="bi bi-pencil me-1"></i> Edit Asesor
                </a>
            @endcan
            <a href="{{ route('assessors.qualifications.index', $assessor) }}" class="btn btn-outline-secondary">
                <i class="bi bi-patch-check me-1"></i> Kualifikasi
            </a>
            <a href="{{ route('assessors.schemes.index', $assessor) }}" class="btn btn-outline-secondary">
                <i class="bi bi-journal-check me-1"></i> Skema
            </a>
            <a href="{{ route('assessors.documents.index', $assessor) }}" class="btn btn-outline-secondary">
                <i class="bi bi-folder2-open me-1"></i> Dokumen
            </a>
            <a href="{{ route('assessors.activity', $assessor) }}" class="btn btn-outline-secondary">
                <i class="bi bi-clock-history me-1"></i> Riwayat
            </a>
            @can('delete', $assessor)
                <form method="POST" action="{{ route('assessors.destroy', $assessor) }}"
                      onsubmit="return confirm('Arsipkan asesor ini? Data tidak dihapus permanen dan riwayat audit tetap tersimpan.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger">
                        <i class="bi bi-archive me-1"></i> Arsipkan
                    </button>
                </form>
            @endcan
            <a href="{{ route('assessors.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @php
        $user = auth()->user();
        $transitions = collect($allowedTransitions)
            ->filter(fn ($target) => $user->can('transition', [$assessor, $target]))
            ->values();
        $documentStatus = fn ($document) => \App\Enums\DocumentStatus::tryFrom((string) ($document->metadata['verification_status'] ?? 'pending'))
            ?? \App\Enums\DocumentStatus::Pending;
        $activeSchemes = $schemeAuthorizations->where('is_active', true)->count();
    @endphp

    <div class="row g-3 mb-3">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="text-muted small">Status Asesor</div>
                    <div class="fs-5 fw-semibold mt-1"><x-assessor-status :status="$assessor->status" /></div>
                    <div class="small text-muted mt-2">Status hanya berubah melalui transisi resmi.</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="text-muted small">Kualifikasi / Kompetensi</div>
                    <div class="fs-4 fw-bold mt-1">{{ $qualifications->count() }}</div>
                    <div class="small text-muted mt-2">Kualifikasi tercatat untuk asesor ini.</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="text-muted small">Kewenangan Skema</div>
                    <div class="fs-4 fw-bold mt-1">{{ $activeSchemes }}</div>
                    <div class="small text-muted mt-2">Skema aktif dari {{ $schemeAuthorizations->count() }} kewenangan.</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="text-muted small">Masa Berlaku Sertifikat</div>
                    <div class="fs-6 fw-semibold mt-1">
                        {{ $assessor->certified_at?->format('d-m-Y') ?? '-' }} s.d. {{ $assessor->certificate_expires_at?->format('d-m-Y') ?? '-' }}
                    </div>
                    <div class="small text-muted mt-2">{{ $documents->count() }} dokumen pendukung tersimpan.</div>
                </div>
            </div>
        </div>
    </div>

    <ul class="nav nav-tabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-profil" type="button" role="tab">Profil Asesor</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-status" type="button" role="tab">Status</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-kualifikasi" type="button" role="tab">Kualifikasi</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-skema" type="button" role="tab">Kewenangan Skema</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-dokumen" type="button" role="tab">Dokumen</button>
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
                        <dt class="col-sm-4">Nama Lengkap</dt><dd class="col-sm-8">{{ $assessor->name }}</dd>
                        <dt class="col-sm-4">Gelar</dt><dd class="col-sm-8">{{ $assessor->title ?: '-' }}</dd>
                        <dt class="col-sm-4">No. Registrasi</dt><dd class="col-sm-8 font-monospace">{{ $assessor->registration_number }}</dd>
                        <dt class="col-sm-4">NIK / Identitas</dt><dd class="col-sm-8 font-monospace">{{ $assessor->national_id ?: '-' }}</dd>
                        <dt class="col-sm-4">Dibuat</dt><dd class="col-sm-8">{{ $assessor->created_at?->format('d-m-Y H:i') }}</dd>
                        <dt class="col-sm-4">Diperbarui</dt><dd class="col-sm-8">{{ $assessor->updated_at?->format('d-m-Y H:i') }}</dd>
                    </dl>
                </div>
                <div class="col-12 col-lg-6">
                    <h2 class="h6 text-uppercase text-muted border-bottom pb-2">Akun Pengguna</h2>
                    <dl class="row mb-0 small">
                        <dt class="col-sm-4">Nama Akun</dt><dd class="col-sm-8">{{ $assessor->user?->name ?? 'Belum terhubung' }}</dd>
                        <dt class="col-sm-4">Email Akun</dt><dd class="col-sm-8">{{ $assessor->user?->email ?? '-' }}</dd>
                        <dt class="col-sm-4">Username</dt><dd class="col-sm-8">{{ $assessor->user?->username ?? '-' }}</dd>
                        <dt class="col-sm-4">Status Akun</dt>
                        <dd class="col-sm-8">
                            @if ($assessor->user)
                                <span class="badge text-bg-{{ $assessor->user->is_active ? 'success' : 'secondary' }}">
                                    {{ $assessor->user->is_active ? 'Aktif' : 'Tidak Aktif' }}
                                </span>
                            @else
                                -
                            @endif
                        </dd>
                    </dl>
                </div>
                <div class="col-12 col-lg-6">
                    <h2 class="h6 text-uppercase text-muted border-bottom pb-2">Kontak</h2>
                    <dl class="row mb-0 small">
                        <dt class="col-sm-4">Email</dt><dd class="col-sm-8">{{ $assessor->email ?: '-' }}</dd>
                        <dt class="col-sm-4">Telepon</dt><dd class="col-sm-8">{{ $assessor->phone ?: '-' }}</dd>
                        <dt class="col-sm-4">Alamat</dt><dd class="col-sm-8">{{ $assessor->address ?: '-' }}</dd>
                    </dl>
                </div>
                <div class="col-12 col-lg-6">
                    <h2 class="h6 text-uppercase text-muted border-bottom pb-2">Mitra, TUK, dan Sertifikat</h2>
                    <dl class="row mb-0 small">
                        <dt class="col-sm-4">Mitra</dt><dd class="col-sm-8">{{ $assessor->mitra?->name ?? '-' }}</dd>
                        <dt class="col-sm-4">TUK</dt><dd class="col-sm-8">{{ $assessor->tuk?->name ?? '-' }}</dd>
                        <dt class="col-sm-4">No. Sertifikat</dt><dd class="col-sm-8 font-monospace">{{ $assessor->certificate_number ?: '-' }}</dd>
                        <dt class="col-sm-4">Catatan</dt><dd class="col-sm-8">{{ $assessor->notes ?: '-' }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="tab-pane fade p-3" id="tab-status" role="tabpanel">
            <div class="row g-4">
                <div class="col-12 col-lg-6">
                    <h2 class="h6 text-uppercase text-muted border-bottom pb-2">Status Keaktifan</h2>
                    <dl class="row mb-0 small">
                        <dt class="col-sm-5">Status Saat Ini</dt><dd class="col-sm-7"><x-assessor-status :status="$assessor->status" /></dd>
                        <dt class="col-sm-5">Dapat Ditugaskan</dt>
                        <dd class="col-sm-7">{{ $assessor->isOperational() ? 'Ya, status aktif' : 'Tidak, status tidak aktif' }}</dd>
                        <dt class="col-sm-5">Catatan Internal</dt><dd class="col-sm-7">{{ $assessor->notes ?: '-' }}</dd>
                    </dl>
                </div>

                <div class="col-12 col-lg-6">
                    <h2 class="h6 text-uppercase text-muted border-bottom pb-2">Ubah Status</h2>
                    @if ($transitions->isNotEmpty())
                        <form method="POST" action="{{ route('assessors.status', $assessor) }}">
                            @csrf
                            @method('PATCH')
                            <div class="mb-2">
                                <label for="status_transition" class="form-label fw-semibold small">Status Tujuan</label>
                                <select class="form-select" id="status_transition" name="status" required>
                                    @foreach ($transitions as $target)
                                        <option value="{{ $target->value }}">{{ $target->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-2">
                                <label for="status_reason" class="form-label fw-semibold small">Alasan</label>
                                <textarea class="form-control" id="status_reason" name="reason" rows="2" maxlength="1000"
                                          placeholder="Wajib untuk penangguhan, penonaktifan, kedaluwarsa, atau pengarsipan."></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm"
                                    onclick="return confirm('Ubah status asesor ini? Riwayat tetap tersimpan.');">
                                <i class="bi bi-arrow-repeat me-1"></i> Simpan Status
                            </button>
                        </form>
                    @else
                        <p class="small text-muted mt-3 mb-0">Tidak ada transisi status yang tersedia untuk akun Anda.</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="tab-pane fade p-3" id="tab-kualifikasi" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="small text-muted">{{ $qualifications->count() }} kualifikasi tercatat.</span>
                <a href="{{ route('assessors.qualifications.index', $assessor) }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-patch-check me-1"></i> Kelola Kualifikasi
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Jenis</th><th>Nama</th><th>No. Dokumen</th><th>Penerbit</th><th>Berlaku s.d.</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($qualifications->take(10) as $qualification)
                            <tr>
                                <td class="small">{{ $qualification->typeLabel() }}</td>
                                <td class="small fw-semibold">{{ $qualification->name }}</td>
                                <td class="small font-monospace">{{ $qualification->document_number ?: '-' }}</td>
                                <td class="small">{{ $qualification->issuer ?: '-' }}</td>
                                <td class="small text-nowrap">{{ $qualification->expires_at?->format('d-m-Y') ?? '-' }}</td>
                                <td>
                                    <span class="badge text-bg-{{ $qualification->is_active ? 'success' : 'secondary' }}">
                                        {{ $qualification->is_active ? 'Aktif' : 'Tidak Aktif' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">Kualifikasi belum dicatat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade p-3" id="tab-skema" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="small text-muted">{{ $activeSchemes }} kewenangan skema aktif.</span>
                <a href="{{ route('assessors.schemes.index', $assessor) }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-journal-check me-1"></i> Kelola Skema
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Skema</th><th>Diberikan</th><th>Berakhir</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($schemeAuthorizations->take(10) as $authorization)
                            <tr>
                                <td class="small fw-semibold">{{ $authorization->scheme?->name ?? 'Skema tidak ditemukan' }}</td>
                                <td class="small text-nowrap">{{ $authorization->assigned_at?->format('d-m-Y') ?? '-' }}</td>
                                <td class="small text-nowrap">{{ $authorization->expires_at?->format('d-m-Y') ?? '-' }}</td>
                                <td>
                                    <span class="badge text-bg-{{ $authorization->is_active ? 'success' : 'secondary' }}">
                                        {{ $authorization->is_active ? 'Aktif' : 'Tidak Aktif' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">Kewenangan skema belum dicatat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade p-3" id="tab-dokumen" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="small text-muted">{{ $documents->count() }} dokumen tersimpan pada penyimpanan privat.</span>
                <a href="{{ route('assessors.documents.index', $assessor) }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-folder2-open me-1"></i> Kelola Dokumen
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Jenis</th><th>Nama File</th><th>Status Verifikasi</th><th>Diunggah</th><th class="text-end">Aksi</th></tr></thead>
                    <tbody>
                        @forelse ($documents->take(5) as $document)
                            @php $status = $documentStatus($document); @endphp
                            <tr>
                                <td class="small">{{ \App\Enums\AssessorDocumentType::labelFor($document->category) }}</td>
                                <td class="small">{{ $document->original_name }}</td>
                                <td><span class="badge rounded-pill text-bg-{{ $status->badgeClass() }}">{{ $status->label() }}</span></td>
                                <td class="small text-muted">{{ $document->created_at?->format('d-m-Y H:i') }}</td>
                                <td class="text-end">
                                    <a href="{{ route('assessors.documents.download', [$assessor, $document->id]) }}"
                                       class="btn btn-sm btn-outline-secondary" title="Unduh">
                                        <i class="bi bi-download"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Dokumen belum tersedia.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade p-3" id="tab-riwayat" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="small text-muted">Maksimal 10 aktivitas terbaru.</span>
                <a href="{{ route('assessors.activity', $assessor) }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-clock-history me-1"></i> Lihat Semua
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Waktu</th><th>Aksi</th><th>Aktor</th><th>Ringkasan</th></tr></thead>
                    <tbody>
                        @forelse ($activities as $activity)
                            <tr>
                                <td class="small text-muted text-nowrap">{{ $activity->created_at?->format('d-m-Y H:i') }}</td>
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
