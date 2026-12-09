@extends('layouts.app')

@section('title', 'Detail TUK')

@section('page-header')
    <x-page-header :title="$tuk->name" :subtitle="'Kode '.$tuk->code.' - '.($tuk->mitra?->name ?? 'Mitra tidak diketahui')">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Manajemen TUK', 'url' => route('tuks.index')],
                ['label' => $tuk->name],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @can('update', $tuk)
                <a href="{{ route('tuks.edit', $tuk) }}" class="btn btn-primary">
                    <i class="bi bi-pencil me-1"></i> Edit TUK
                </a>
            @endcan
            <a href="{{ route('tuks.facilities.index', $tuk) }}" class="btn btn-outline-secondary">
                <i class="bi bi-tools me-1"></i> Fasilitas
            </a>
            <a href="{{ route('tuks.documents.index', $tuk) }}" class="btn btn-outline-secondary">
                <i class="bi bi-folder2-open me-1"></i> Dokumen
            </a>
            <a href="{{ route('tuks.activity', $tuk) }}" class="btn btn-outline-secondary">
                <i class="bi bi-clock-history me-1"></i> Riwayat
            </a>
            <a href="{{ route('tuks.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @php
        $user = auth()->user();
        $transitions = collect($allowedTransitions)
            ->filter(fn ($target) => $user->can('transition', [$tuk, $target]))
            ->values();
        $documentStatus = fn ($document) => \App\Enums\DocumentStatus::tryFrom((string) ($document->metadata['verification_status'] ?? 'pending'))
            ?? \App\Enums\DocumentStatus::Pending;
    @endphp

    <div class="row g-3 mb-3">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="text-muted small">Status TUK</div>
                    <div class="fs-5 fw-semibold mt-1"><x-tuk-status :status="$tuk->status" /></div>
                    <div class="small text-muted mt-2">Status hanya berubah melalui transisi resmi.</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="text-muted small">Fasilitas</div>
                    <div class="fs-4 fw-bold mt-1">{{ $facilities->count() }}</div>
                    <div class="small text-muted mt-2">Fasilitas tercatat pada TUK ini.</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="text-muted small">Jadwal Asesmen</div>
                    <div class="fs-4 fw-bold mt-1">{{ $scheduleCount }}</div>
                    <div class="small text-muted mt-2">{{ $registrationCount }} pendaftaran terkait.</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="text-muted small">Masa Berlaku</div>
                    <div class="fs-6 fw-semibold mt-1">
                        {{ $tuk->valid_from?->format('d-m-Y') ?? '-' }} s.d. {{ $tuk->valid_until?->format('d-m-Y') ?? '-' }}
                    </div>
                    <div class="small text-muted mt-2">Tidak mengubah status otomatis.</div>
                </div>
            </div>
        </div>
    </div>

    <ul class="nav nav-tabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-profil" type="button" role="tab">Profil TUK</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-status" type="button" role="tab">Status &amp; Verifikasi</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-fasilitas" type="button" role="tab">Fasilitas</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-dokumen" type="button" role="tab">Dokumen</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-jadwal" type="button" role="tab">Jadwal</button>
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
                        <dt class="col-sm-4">Kode TUK</dt><dd class="col-sm-8 font-monospace">{{ $tuk->code }}</dd>
                        <dt class="col-sm-4">Nama TUK</dt><dd class="col-sm-8">{{ $tuk->name }}</dd>
                        <dt class="col-sm-4">Jenis TUK</dt>
                        <dd class="col-sm-8">{{ $tuk->type ? (config('sim_serti.tuk_types.'.$tuk->type) ?? $tuk->type) : '-' }}</dd>
                        <dt class="col-sm-4">Kapasitas</dt><dd class="col-sm-8">{{ $tuk->capacity ?? '-' }}</dd>
                        <dt class="col-sm-4">Dibuat</dt><dd class="col-sm-8">{{ $tuk->created_at?->format('d-m-Y H:i') }}</dd>
                        <dt class="col-sm-4">Diperbarui</dt><dd class="col-sm-8">{{ $tuk->updated_at?->format('d-m-Y H:i') }}</dd>
                    </dl>
                </div>
                <div class="col-12 col-lg-6">
                    <h2 class="h6 text-uppercase text-muted border-bottom pb-2">Mitra Induk</h2>
                    <dl class="row mb-0 small">
                        <dt class="col-sm-4">Nama Mitra</dt>
                        <dd class="col-sm-8">
                            @if ($tuk->mitra)
                                <a href="{{ route('mitras.show', $tuk->mitra) }}" class="text-decoration-none">{{ $tuk->mitra->name }}</a>
                            @else
                                -
                            @endif
                        </dd>
                        <dt class="col-sm-4">Kode Mitra</dt><dd class="col-sm-8 font-monospace">{{ $tuk->mitra?->code ?? '-' }}</dd>
                        <dt class="col-sm-4">Email Mitra</dt><dd class="col-sm-8">{{ $tuk->mitra?->email ?? '-' }}</dd>
                        <dt class="col-sm-4">Telepon Mitra</dt><dd class="col-sm-8">{{ $tuk->mitra?->phone ?? '-' }}</dd>
                    </dl>
                </div>
                <div class="col-12 col-lg-6">
                    <h2 class="h6 text-uppercase text-muted border-bottom pb-2">Alamat</h2>
                    <dl class="row mb-0 small">
                        <dt class="col-sm-4">Alamat</dt><dd class="col-sm-8">{{ $tuk->address ?: '-' }}</dd>
                        <dt class="col-sm-4">Provinsi</dt><dd class="col-sm-8">{{ $tuk->province ?: '-' }}</dd>
                        <dt class="col-sm-4">Kabupaten/Kota</dt><dd class="col-sm-8">{{ $tuk->city ?: '-' }}</dd>
                        <dt class="col-sm-4">Kecamatan</dt><dd class="col-sm-8">{{ $tuk->district ?: '-' }}</dd>
                        <dt class="col-sm-4">Kelurahan/Desa</dt><dd class="col-sm-8">{{ $tuk->village ?: '-' }}</dd>
                        <dt class="col-sm-4">Kode Pos</dt><dd class="col-sm-8">{{ $tuk->postal_code ?: '-' }}</dd>
                    </dl>
                </div>
                <div class="col-12 col-lg-6">
                    <h2 class="h6 text-uppercase text-muted border-bottom pb-2">Kontak dan Penanggung Jawab</h2>
                    <dl class="row mb-0 small">
                        <dt class="col-sm-4">Telepon</dt><dd class="col-sm-8">{{ $tuk->phone ?: '-' }}</dd>
                        <dt class="col-sm-4">Email</dt><dd class="col-sm-8">{{ $tuk->email ?: '-' }}</dd>
                        <dt class="col-sm-4">Nama PJ</dt><dd class="col-sm-8">{{ $tuk->contact_person ?: '-' }}</dd>
                        <dt class="col-sm-4">Jabatan PJ</dt><dd class="col-sm-8">{{ $tuk->contact_position ?: '-' }}</dd>
                        <dt class="col-sm-4">Telepon PJ</dt><dd class="col-sm-8">{{ $tuk->contact_phone ?: '-' }}</dd>
                        <dt class="col-sm-4">Email PJ</dt><dd class="col-sm-8">{{ $tuk->contact_email ?: '-' }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="tab-pane fade p-3" id="tab-status" role="tabpanel">
            <div class="row g-4">
                <div class="col-12 col-lg-6">
                    <h2 class="h6 text-uppercase text-muted border-bottom pb-2">Verifikasi</h2>
                    <dl class="row mb-0 small">
                        <dt class="col-sm-5">Status Saat Ini</dt><dd class="col-sm-7"><x-tuk-status :status="$tuk->status" /></dd>
                        <dt class="col-sm-5">Diajukan</dt><dd class="col-sm-7">{{ $tuk->submitted_at?->format('d-m-Y H:i') ?? '-' }}</dd>
                        <dt class="col-sm-5">Diverifikasi</dt><dd class="col-sm-7">{{ $tuk->verified_at?->format('d-m-Y H:i') ?? '-' }}</dd>
                        <dt class="col-sm-5">Diverifikasi Oleh</dt><dd class="col-sm-7">{{ $tuk->verifier?->name ?? '-' }}</dd>
                        <dt class="col-sm-5">Catatan</dt><dd class="col-sm-7">{{ $tuk->notes ?: '-' }}</dd>
                    </dl>
                </div>

                <div class="col-12 col-lg-6">
                    <h2 class="h6 text-uppercase text-muted border-bottom pb-2">Ubah Status</h2>
                    @if ($transitions->isNotEmpty())
                        <form method="POST" action="{{ route('tuks.status', $tuk) }}">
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
                                          placeholder="Wajib untuk perlu perbaikan, ditolak, ditangguhkan, atau nonaktif."></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm"
                                    onclick="return confirm('Ubah status TUK ini? Riwayat operasional tetap tersimpan.');">
                                <i class="bi bi-arrow-repeat me-1"></i> Simpan Status
                            </button>
                        </form>
                    @else
                        <p class="small text-muted mt-3 mb-0">Tidak ada transisi status yang tersedia untuk akun Anda.</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="tab-pane fade p-3" id="tab-fasilitas" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="small text-muted">{{ $facilities->count() }} fasilitas tercatat.</span>
                <a href="{{ route('tuks.facilities.index', $tuk) }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-tools me-1"></i> Kelola Fasilitas
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr><th>Nama</th><th>Kategori</th><th>Jumlah</th><th>Kondisi</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($facilities->take(10) as $facility)
                            <tr>
                                <td class="small fw-semibold">{{ $facility->name }}</td>
                                <td class="small">{{ config('sim_serti.tuk_facility_categories.'.$facility->category) ?? $facility->category }}</td>
                                <td class="small">{{ $facility->quantity ?? '-' }}</td>
                                <td>
                                    <span class="badge rounded-pill text-bg-{{ $facility->condition->badgeClass() }}">
                                        {{ $facility->condition->label() }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">Fasilitas belum dicatat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade p-3" id="tab-dokumen" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="small text-muted">{{ $documents->count() }} dokumen tersimpan pada penyimpanan privat.</span>
                <a href="{{ route('tuks.documents.index', $tuk) }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-folder2-open me-1"></i> Kelola Dokumen
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr><th>Jenis</th><th>Nama File</th><th>Status Verifikasi</th><th>Diunggah</th><th class="text-end">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($documents->take(5) as $document)
                            @php $status = $documentStatus($document); @endphp
                            <tr>
                                <td class="small">{{ \App\Enums\TukDocumentType::labelFor($document->category) }}</td>
                                <td class="small">{{ $document->original_name }}</td>
                                <td><span class="badge rounded-pill text-bg-{{ $status->badgeClass() }}">{{ $status->label() }}</span></td>
                                <td class="small text-muted">{{ $document->created_at?->format('d-m-Y H:i') }}</td>
                                <td class="text-end">
                                    <a href="{{ route('tuks.documents.download', [$tuk, $document->id]) }}"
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

        <div class="tab-pane fade p-3" id="tab-jadwal" role="tabpanel">
            @if ($schedules->isEmpty())
                <div class="text-center text-muted py-5">
                    <i class="bi bi-calendar2-x fs-2 d-block mb-2"></i>
                    Belum ada jadwal asesmen yang terhubung dengan TUK ini.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Tanggal</th><th>Skema</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach ($schedules as $schedule)
                                <tr>
                                    <td class="small">{{ $schedule->assessment_date?->format('d-m-Y') ?? '-' }}</td>
                                    <td class="small">{{ $schedule->scheme?->name ?? '-' }}</td>
                                    <td class="small">{{ $schedule->status?->label() ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="tab-pane fade p-3" id="tab-riwayat" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="small text-muted">Maksimal 10 aktivitas terbaru.</span>
                <a href="{{ route('tuks.activity', $tuk) }}" class="btn btn-sm btn-outline-secondary">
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
