@extends('layouts.app')

@section('title', 'Detail Asesi')

@php
    $tabs = [
        'identitas' => 'Profil & Identitas',
        'kontak' => 'Kontak & Alamat',
        'pendidikan' => 'Pendidikan & Pekerjaan',
        'akun' => 'Akun Tertaut',
        'verifikasi' => 'Verifikasi Profil',
        'perubahan-identitas' => 'Perubahan Identitas',
        'riwayat-identitas' => 'Riwayat Identitas',
        'dokumen' => 'Dokumen',
        'sertifikasi' => 'Riwayat Sertifikasi',
        'audit' => 'Audit Log',
        'timeline' => 'Linimasa',
    ];
    $activeTab = array_key_exists((string) request('tab', 'identitas'), $tabs) ? (string) request('tab', 'identitas') : 'identitas';
@endphp

@section('page-header')
    <x-page-header :title="$applicant->name" :subtitle="'Nomor Asesi '.($applicant->applicant_number ?? '-').' • '.($applicant->profile_status?->label() ?? '-')">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Master Asesi', 'url' => route('applicants.index')],
                ['label' => $applicant->applicant_number ?? 'Detail'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @can('update', $applicant)
                <a href="{{ route('applicants.edit', $applicant) }}" class="btn btn-primary">
                    <i class="bi bi-pencil me-1"></i> Edit Data
                </a>
                <form method="POST" action="{{ route('applicants.toggle-active', $applicant) }}"
                      onsubmit="return confirm('Ubah status aktif asesi ini?');">
                    @csrf
                    <button type="submit" class="btn btn-outline-{{ $applicant->is_active ? 'danger' : 'success' }}">
                        <i class="bi bi-{{ $applicant->is_active ? 'person-dash' : 'person-check' }} me-1"></i>
                        {{ $applicant->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                    </button>
                </form>
            @endcan
            <a href="{{ route('applicants.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="row g-3 mb-3">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card sim-card h-100"><div class="card-body">
                <div class="text-muted small">Status Profil</div>
                <div class="fs-5 fw-semibold mt-1">
                    @if ($applicant->profile_status)
                        <span class="badge text-bg-{{ $applicant->profile_status->tone() }}">{{ $applicant->profile_status->label() }}</span>
                    @else
                        -
                    @endif
                </div>
                <div class="small text-muted mt-2">
                    @if ($applicant->profile_verified_at)
                        Diverifikasi {{ $applicant->profile_verified_at->format('d-m-Y H:i') }} oleh {{ $applicant->verifier?->name ?? '-' }}
                    @else
                        Belum diverifikasi
                    @endif
                </div>
            </div></div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card sim-card h-100"><div class="card-body">
                <div class="text-muted small">Status Aktif</div>
                <div class="fs-5 fw-semibold mt-1">
                    <span class="badge text-bg-{{ $applicant->is_active ? 'success' : 'dark' }}">{{ $applicant->is_active ? 'Aktif' : 'Tidak Aktif' }}</span>
                </div>
                <div class="small text-muted mt-2">Status data: {{ $applicant->status?->label() ?? '-' }}</div>
            </div></div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card sim-card h-100"><div class="card-body">
                <div class="text-muted small">Pendaftaran Sertifikasi</div>
                <div class="fs-3 fw-bold">{{ count($history['registrations']) }}</div>
                <div class="small text-muted">{{ count($history['certificates']) }} sertifikat terkait</div>
            </div></div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card sim-card h-100"><div class="card-body">
                <div class="text-muted small">Permintaan Identitas Pending</div>
                <div class="fs-3 fw-bold">{{ $pendingIdentityRequest ? 1 : 0 }}</div>
                <div class="small text-muted">{{ $applicant->documents->count() }} dokumen privat</div>
            </div></div>
        </div>
    </div>

    @if ($applicant->profile_revision_notes)
        <div class="alert alert-danger d-flex gap-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill mt-1"></i>
            <div class="small"><strong>Catatan revisi profil:</strong> {{ $applicant->profile_revision_notes }}</div>
        </div>
    @endif

    <ul class="nav nav-tabs flex-wrap" role="tablist">
        @foreach ($tabs as $key => $label)
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === $key ? 'active' : '' }}" data-bs-toggle="tab"
                        data-bs-target="#tab-{{ $key }}" type="button" role="tab">{{ $label }}</button>
            </li>
        @endforeach
    </ul>

    <div class="tab-content card sim-card border-top-0 rounded-top-0">
        <div class="tab-pane fade {{ $activeTab === 'identitas' ? 'show active' : '' }} p-3" id="tab-identitas" role="tabpanel">
            <dl class="row mb-0 small">
                <dt class="col-sm-3">Nomor Asesi</dt><dd class="col-sm-9 font-monospace">{{ $applicant->applicant_number ?? '-' }}</dd>
                <dt class="col-sm-3">Nama Lengkap</dt><dd class="col-sm-9">{{ $applicant->name }}</dd>
                <dt class="col-sm-3">NIK</dt><dd class="col-sm-9 font-monospace">{{ $applicant->nikFor(auth()->user()) ?? '-' }}</dd>
                <dt class="col-sm-3">Tempat / Tanggal Lahir</dt><dd class="col-sm-9">{{ $applicant->birth_place ?: '-' }}, {{ $applicant->birth_date?->format('d-m-Y') ?? '-' }}</dd>
                <dt class="col-sm-3">Jenis Kelamin</dt><dd class="col-sm-9">{{ $applicant->gender === 'L' ? 'Laki-laki' : ($applicant->gender === 'P' ? 'Perempuan' : '-') }}</dd>
                <dt class="col-sm-3">Kewarganegaraan</dt><dd class="col-sm-9">{{ $applicant->citizenship ?: '-' }}</dd>
                <dt class="col-sm-3">Agama</dt><dd class="col-sm-9">{{ $applicant->religion ?: '-' }}</dd>
                <dt class="col-sm-3">Status Pernikahan</dt><dd class="col-sm-9">{{ $applicant->marital_status ?: '-' }}</dd>
                <dt class="col-sm-3">Foto</dt><dd class="col-sm-9">@if ($applicant->photo_path)<span class="badge text-bg-light">Tersimpan privat</span>@else - @endif</dd>
            </dl>
        </div>

        <div class="tab-pane fade {{ $activeTab === 'kontak' ? 'show active' : '' }} p-3" id="tab-kontak" role="tabpanel">
            <dl class="row mb-0 small">
                <dt class="col-sm-3">Email</dt><dd class="col-sm-9">{{ $applicant->email ?: '-' }}</dd>
                <dt class="col-sm-3">Telepon</dt><dd class="col-sm-9">{{ $applicant->phone ?: '-' }}</dd>
                <dt class="col-sm-3">WhatsApp</dt><dd class="col-sm-9">{{ $applicant->whatsapp ?: '-' }}</dd>
                <dt class="col-sm-3">Alamat</dt><dd class="col-sm-9">{{ $applicant->address ?: '-' }}</dd>
                <dt class="col-sm-3">Kelurahan/Desa</dt><dd class="col-sm-9">{{ $applicant->village ?: '-' }}</dd>
                <dt class="col-sm-3">Kecamatan</dt><dd class="col-sm-9">{{ $applicant->district ?: '-' }}</dd>
                <dt class="col-sm-3">Kabupaten/Kota</dt><dd class="col-sm-9">{{ $applicant->city ?: '-' }}</dd>
                <dt class="col-sm-3">Provinsi</dt><dd class="col-sm-9">{{ $applicant->province ?: '-' }}</dd>
                <dt class="col-sm-3">Kode Pos</dt><dd class="col-sm-9">{{ $applicant->postal_code ?: '-' }}</dd>
            </dl>
        </div>

        <div class="tab-pane fade {{ $activeTab === 'pendidikan' ? 'show active' : '' }} p-3" id="tab-pendidikan" role="tabpanel">
            <dl class="row mb-0 small">
                <dt class="col-sm-3">Pendidikan Terakhir</dt><dd class="col-sm-9">{{ $applicant->education_level ?: '-' }}</dd>
                <dt class="col-sm-3">Program Studi</dt><dd class="col-sm-9">{{ $applicant->program_study ?: '-' }}</dd>
                <dt class="col-sm-3">Tahun Lulus</dt><dd class="col-sm-9">{{ $applicant->graduation_year ?: '-' }}</dd>
                <dt class="col-sm-3">Nomor Ijazah</dt><dd class="col-sm-9">{{ $applicant->diploma_number ?: '-' }}</dd>
                <dt class="col-sm-3">Pekerjaan</dt><dd class="col-sm-9">{{ $applicant->occupation ?: '-' }}</dd>
                <dt class="col-sm-3">Status Pekerjaan</dt><dd class="col-sm-9">{{ $applicant->employment_status ? ((array) config('sim_serti.applicant_employment_statuses', []))[$applicant->employment_status] ?? $applicant->employment_status : '-' }}</dd>
                <dt class="col-sm-3">Bidang Pekerjaan</dt><dd class="col-sm-9">{{ $applicant->employment_field ?: '-' }}</dd>
                <dt class="col-sm-3">Instansi/Perusahaan</dt><dd class="col-sm-9">{{ $applicant->institution_name ?: '-' }}</dd>
                <dt class="col-sm-3">Alamat Perusahaan</dt><dd class="col-sm-9">{{ $applicant->company_address ?: '-' }}</dd>
                <dt class="col-sm-3">Jabatan</dt><dd class="col-sm-9">{{ $applicant->position ?: '-' }}</dd>
                <dt class="col-sm-3">Lama/Pengalaman Kerja</dt><dd class="col-sm-9">{{ $applicant->work_experience ?: '-' }}</dd>
                <dt class="col-sm-3">Catatan</dt><dd class="col-sm-9">{{ $applicant->notes ?: '-' }}</dd>
            </dl>
        </div>

        <div class="tab-pane fade {{ $activeTab === 'akun' ? 'show active' : '' }} p-3" id="tab-akun" role="tabpanel">
            @if ($applicant->user)
                <dl class="row mb-0 small">
                    <dt class="col-sm-3">Nama Akun</dt><dd class="col-sm-9">{{ $applicant->user->name }}</dd>
                    <dt class="col-sm-3">Email Login</dt><dd class="col-sm-9">{{ $applicant->user->email }}</dd>
                    <dt class="col-sm-3">Username</dt><dd class="col-sm-9">{{ $applicant->user->username ?: '-' }}</dd>
                    <dt class="col-sm-3">Status Akun</dt><dd class="col-sm-9">{{ $applicant->user->is_active ? 'Aktif' : 'Tidak Aktif' }}</dd>
                    <dt class="col-sm-3">Terakhir Login</dt><dd class="col-sm-9">{{ $applicant->user->last_login_at?->format('d-m-Y H:i') ?? '-' }}</dd>
                </dl>
            @else
                <div class="alert alert-light border mb-0 small">
                    Profil asesi ini belum tertaut ke akun pengguna. Asesi dapat ditautkan melalui menu Edit jika diperlukan.
                </div>
            @endif
        </div>

        <div class="tab-pane fade {{ $activeTab === 'verifikasi' ? 'show active' : '' }} p-3" id="tab-verifikasi" role="tabpanel">
            <div class="row g-3">
                <div class="col-lg-6">
                    <h2 class="h6 text-uppercase text-muted">Status Verifikasi Profil</h2>
                    <dl class="row small">
                        <dt class="col-sm-5">Status Profil</dt>
                        <dd class="col-sm-7">
                            @if ($applicant->profile_status)
                                <span class="badge text-bg-{{ $applicant->profile_status->tone() }}">{{ $applicant->profile_status->label() }}</span>
                            @else - @endif
                        </dd>
                        <dt class="col-sm-5">Diverifikasi Pada</dt><dd class="col-sm-7">{{ $applicant->profile_verified_at?->format('d-m-Y H:i') ?? '-' }}</dd>
                        <dt class="col-sm-5">Diverifikasi Oleh</dt><dd class="col-sm-7">{{ $applicant->verifier?->name ?? '-' }}</dd>
                        <dt class="col-sm-5">Catatan Revisi</dt><dd class="col-sm-7">{{ $applicant->profile_revision_notes ?: '-' }}</dd>
                    </dl>
                    <p class="small text-muted mb-0">Status profil terpisah dari status akun dan status pendaftaran.</p>
                </div>
                <div class="col-lg-6">
                    @can('verify', $applicant)
                        <form method="POST" action="{{ route('applicants.verify', $applicant) }}" class="mb-3">
                            @csrf
                            <button type="submit" class="btn btn-success" @disabled(! $applicant->isProfileComplete())>
                                <i class="bi bi-patch-check me-1"></i> Verifikasi Profil
                            </button>
                            @if (! $applicant->isProfileComplete())
                                <div class="form-text">Field wajib belum lengkap sehingga profil belum dapat diverifikasi.</div>
                            @endif
                        </form>
                    @endcan
                    @can('rejectRevision', $applicant)
                        <form method="POST" action="{{ route('applicants.reject-revision', $applicant) }}">
                            @csrf
                            <label for="reason" class="form-label fw-semibold">Alasan Perlu Revisi</label>
                            <textarea class="form-control @error('reason') is-invalid @enderror" id="reason" name="reason" rows="2" required maxlength="1000">{{ old('reason') }}</textarea>
                            @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <button type="submit" class="btn btn-outline-danger mt-2">
                                <i class="bi bi-arrow-counterclockwise me-1"></i> Kembalikan untuk Revisi
                            </button>
                        </form>
                    @endcan
                </div>
            </div>
        </div>

        <div class="tab-pane fade {{ $activeTab === 'perubahan-identitas' ? 'show active' : '' }} p-3" id="tab-perubahan-identitas" role="tabpanel">
            @forelse ($applicant->identityChangeRequests as $changeRequest)
                @php
                    $oldMasked = \App\Modules\Applicants\Support\ApplicantDataMapper::maskValues((array) $changeRequest->old_values);
                    $newMasked = \App\Modules\Applicants\Support\ApplicantDataMapper::maskValues((array) $changeRequest->new_values);
                @endphp
                <div class="border rounded p-3 mb-3">
                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                        <div>
                            <span class="badge text-bg-{{ $changeRequest->status->tone() }}">{{ $changeRequest->status->label() }}</span>
                            <span class="small text-muted ms-2">Diajukan {{ $changeRequest->created_at?->format('d-m-Y H:i') }} oleh {{ $changeRequest->requester?->name ?? '-' }}</span>
                        </div>
                        @if ($changeRequest->status === \App\Enums\ApplicantIdentityChangeStatus::Pending)
                            @can('reviewIdentityChange', $changeRequest)
                                <div class="d-flex flex-column flex-md-row gap-2">
                                    <form method="POST" action="{{ route('applicants.identity-changes.update', [$applicant, $changeRequest]) }}">
                                        @csrf
                                        <input type="hidden" name="decision" value="approve">
                                        <input type="hidden" name="notes" value="">
                                        <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('Setujui perubahan identitas ini?');">
                                            <i class="bi bi-check2 me-1"></i> Setujui
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('applicants.identity-changes.update', [$applicant, $changeRequest]) }}" class="d-flex gap-2">
                                        @csrf
                                        <input type="hidden" name="decision" value="reject">
                                        <input type="text" name="notes" class="form-control form-control-sm" placeholder="Alasan penolakan" required maxlength="1000">
                                        <button type="submit" class="btn btn-sm btn-outline-danger text-nowrap">
                                            <i class="bi bi-x-circle me-1"></i> Tolak
                                        </button>
                                    </form>
                                </div>
                            @endcan
                        @endif
                    </div>
                    <div class="small"><strong>Alasan:</strong> {{ $changeRequest->reason ?: '-' }}</div>
                    @if ($changeRequest->review_notes)
                        <div class="small"><strong>Catatan review:</strong> {{ $changeRequest->review_notes }}</div>
                    @endif
                    @if ($changeRequest->reviewed_at)
                        <div class="small text-muted">Direview {{ $changeRequest->reviewed_at->format('d-m-Y H:i') }} oleh {{ $changeRequest->reviewer?->name ?? '-' }}</div>
                    @endif
                    <div class="row g-2 mt-2">
                        <div class="col-lg-6">
                            <div class="small fw-semibold text-muted">Data Lama (NIK disamarkan)</div>
                            <pre class="bg-light rounded p-2 small mb-0">{{ json_encode($oldMasked, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                        </div>
                        <div class="col-lg-6">
                            <div class="small fw-semibold text-muted">Data Baru (NIK disamarkan)</div>
                            <pre class="bg-light rounded p-2 small mb-0">{{ json_encode($newMasked, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-muted small">Belum ada permintaan perubahan identitas dari portal Asesi.</div>
            @endforelse
        </div>

        <div class="tab-pane fade {{ $activeTab === 'riwayat-identitas' ? 'show active' : '' }} p-3" id="tab-riwayat-identitas" role="tabpanel">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr><th>Waktu</th><th>Aksi</th><th>Field Berubah</th><th>Aktor</th><th>Catatan</th><th>Data Baru (Masked)</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($applicant->identityChangeHistories as $historyItem)
                            <tr>
                                <td class="small">{{ $historyItem->created_at?->format('d-m-Y H:i') }}</td>
                                <td><span class="badge text-bg-light">{{ $historyItem->action }}</span></td>
                                <td class="small">{{ implode(', ', (array) ($historyItem->changed_fields ?? [])) ?: '-' }}</td>
                                <td class="small">{{ $historyItem->actor?->name ?? '-' }}</td>
                                <td class="small">{{ $historyItem->notes ?: '-' }}</td>
                                <td class="small font-monospace">{{ json_encode($historyItem->new_values, JSON_UNESCAPED_UNICODE) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">Belum ada riwayat perubahan identitas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade {{ $activeTab === 'dokumen' ? 'show active' : '' }} p-3" id="tab-dokumen" role="tabpanel">
            @can('manageDocuments', $applicant)
                <div class="card sim-card mb-3">
                    <div class="card-header">Unggah Dokumen Privat</div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('applicants.documents.store', $applicant) }}" enctype="multipart/form-data" class="row g-2 align-items-end">
                            @csrf
                            <div class="col-md-3">
                                <label for="type" class="form-label small fw-semibold">Jenis Dokumen</label>
                                <select class="form-select form-select-sm" id="type" name="type" required>
                                    @foreach ($documentTypes as $value => $label)
                                        <option value="{{ $value }}" @selected(old('type') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-5">
                                <label for="file" class="form-label small fw-semibold">Berkas</label>
                                <input type="file" class="form-control form-control-sm" id="file" name="file" required>
                            </div>
                            <div class="col-md-2">
                                <label for="notes" class="form-label small fw-semibold">Catatan</label>
                                <input type="text" class="form-control form-control-sm" id="notes" name="notes" maxlength="1000">
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-upload me-1"></i> Unggah</button>
                            </div>
                        </form>
                        <div class="form-text mt-2">
                            Berkas disimpan di disk privat (bukan URL publik), maksimal {{ (int) config('sim_serti.applicant_document_max_kb', 5120) }} KB
                            (pas foto {{ (int) config('sim_serti.applicant_photo_max_kb', 2048) }} KB).
                        </div>
                    </div>
                </div>
            @endcan

            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr><th>Jenis</th><th>Nama Berkas</th><th>Versi</th><th>Status</th><th>Diunggah</th><th>Catatan</th><th class="text-end">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($applicant->documents as $document)
                            @php
                                $meta = (array) ($document->metadata ?? []);
                                $status = (string) ($meta['verification_status'] ?? 'pending');
                            @endphp
                            <tr class="{{ ($meta['is_current'] ?? true) ? '' : 'table-light' }}">
                                <td class="small">{{ $documentTypes[$document->category] ?? $document->category }}</td>
                                <td class="small">
                                    {{ $document->original_name }}
                                    @if (! ($meta['is_current'] ?? true))
                                        <span class="badge text-bg-secondary">Versi Lama/Arsip</span>
                                    @endif
                                </td>
                                <td class="small">v{{ $meta['version'] ?? 1 }}</td>
                                <td>
                                    <span class="badge text-bg-{{ $status === 'verified' ? 'success' : ($status === 'rejected' ? 'danger' : 'warning') }}">
                                        {{ $documentStatuses[$status] ?? $status }}
                                    </span>
                                </td>
                                <td class="small">
                                    {{ $document->created_at?->format('d-m-Y H:i') }}<br>
                                    <span class="text-muted">{{ $document->uploader?->name ?? '-' }}</span>
                                </td>
                                <td class="small">
                                    {{ $meta['notes'] ?? '-' }}
                                    @if (! empty($meta['verification_notes']))
                                        <div class="text-muted">Verifikasi: {{ $meta['verification_notes'] }}</div>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="d-flex flex-wrap gap-1 justify-content-end">
                                        <a href="{{ route('applicants.documents.download', [$applicant, $document->id]) }}" class="btn btn-sm btn-outline-secondary" title="Unduh">
                                            <i class="bi bi-download"></i>
                                        </a>
                                        @can('manageDocuments', $applicant)
                                            <form method="POST" action="{{ route('applicants.documents.archive', [$applicant, $document->id]) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-warning" title="Arsipkan" onclick="return confirm('Arsipkan dokumen ini?');">
                                                    <i class="bi bi-archive"></i>
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                    @can('manageDocuments', $applicant)
                                        <form method="POST" action="{{ route('applicants.documents.verify', [$applicant, $document->id]) }}" class="d-flex gap-1 mt-1 justify-content-end">
                                            @csrf
                                            @method('PATCH')
                                            <select name="verification_status" class="form-select form-select-sm" style="width:auto">
                                                <option value="pending" @selected($status === 'pending')>Menunggu</option>
                                                <option value="verified" @selected($status === 'verified')>Terverifikasi</option>
                                                <option value="rejected" @selected($status === 'rejected')>Ditolak</option>
                                            </select>
                                            <input type="text" name="notes" class="form-control form-control-sm" placeholder="Catatan" style="width:110px">
                                            <button type="submit" class="btn btn-sm btn-outline-primary">Simpan</button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada dokumen privat untuk asesi ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade {{ $activeTab === 'sertifikasi' ? 'show active' : '' }} p-3" id="tab-sertifikasi" role="tabpanel">
            <p class="small text-muted">Data diagregasi langsung dari modul pendaftaran, APL-01/02, penjadwalan, asesmen, rekomendasi, keputusan, sertifikat, dan pembayaran. Tidak ada salinan transaksi pada master asesi.</p>
            <div class="table-responsive mb-3">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>No. Pendaftaran</th><th>Skema</th><th>Mitra</th><th>TUK</th><th>Status</th>
                            <th>APL-01</th><th>APL-02</th><th>Jadwal</th><th>Asesmen</th><th>Rekomendasi</th>
                            <th>Keputusan</th><th>Pembayaran</th><th>Sertifikat (Efektif)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($history['registrations'] as $row)
                            <tr>
                                <td class="small font-monospace">{{ $row['registration_number'] }}</td>
                                <td class="small">{{ $row['scheme'] ?? '-' }}<div class="text-muted">{{ $row['scheme_code'] ?? '' }}</div></td>
                                <td class="small">{{ $row['mitra'] ?? '-' }}</td>
                                <td class="small">{{ $row['tuk'] ?? '-' }}</td>
                                <td class="small">{{ $row['status'] ?? '-' }}<div class="text-muted">{{ $row['registered_at'] ?? '' }}</div></td>
                                <td class="small">{{ $row['apl01_status'] ?? '-' }}</td>
                                <td class="small">{{ $row['apl02_status'] ?? '-' }}</td>
                                <td class="small">{{ $row['schedule_date'] ?? '-' }}</td>
                                <td class="small">{{ $row['assessment_status'] ?? '-' }}</td>
                                <td class="small">{{ $row['recommendation'] ?? '-' }}</td>
                                <td class="small">{{ $row['decision_status'] ?? '-' }}<div class="text-muted">{{ $row['decision_number'] ?? '' }}</div></td>
                                <td class="small">{{ $row['payment_status'] ?? '-' }}<div class="text-muted">{{ $row['payment_invoice'] ?? '' }}</div></td>
                                <td class="small">{{ $row['latest_certificate_effective'] ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="13" class="text-center text-muted py-4">Belum ada riwayat pendaftaran sertifikasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <h2 class="h6 text-uppercase text-muted">Sertifikat</h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr><th>Nomor Sertifikat</th><th>Skema</th><th>Status Tersimpan</th><th>Status Efektif</th><th>Terbit</th><th>Berlaku Sampai</th><th>Dicabut</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($history['certificates'] as $cert)
                            <tr>
                                <td class="small font-monospace">{{ $cert['certificate_number'] }}</td>
                                <td class="small">{{ $cert['scheme_name'] ?? '-' }}</td>
                                <td class="small">{{ $cert['status'] ?? '-' }}</td>
                                <td><span class="badge text-bg-{{ $cert['effective_status'] === 'active' ? 'success' : (in_array($cert['effective_status'], ['revoked', 'expired'], true) ? 'danger' : 'warning') }}">{{ $cert['effective_label'] }}</span></td>
                                <td class="small">{{ $cert['issued_at'] ?? '-' }}</td>
                                <td class="small">{{ $cert['valid_until'] ?? '-' }}</td>
                                <td class="small">{{ $cert['revoked_at'] ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada sertifikat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade {{ $activeTab === 'audit' ? 'show active' : '' }} p-3" id="tab-audit" role="tabpanel">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr><th>Waktu</th><th>Aksi</th><th>Aktor</th><th>Ringkasan</th><th>Nilai Baru (Masked)</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($auditLogs as $log)
                            <tr>
                                <td class="small">{{ $log->created_at?->format('d-m-Y H:i') }}</td>
                                <td class="small"><span class="badge text-bg-light">{{ $log->action }}</span></td>
                                <td class="small">{{ $log->actor_name ?? '-' }}</td>
                                <td class="small">{{ $log->summary ?: '-' }}</td>
                                <td class="small font-monospace text-break" style="max-width:320px">{{ $log->new_values ? json_encode($log->new_values, JSON_UNESCAPED_UNICODE) : '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada audit log untuk asesi ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade {{ $activeTab === 'timeline' ? 'show active' : '' }} p-3" id="tab-timeline" role="tabpanel">
            @forelse ($history['timeline'] as $item)
                <div class="d-flex gap-3 border-bottom py-2">
                    <div class="small text-muted text-nowrap" style="min-width:130px">{{ $item['date'] ?? '-' }}</div>
                    <div class="small">
                        <span class="badge text-bg-light me-1">{{ $item['type'] }}</span>
                        {{ $item['label'] }}
                    </div>
                </div>
            @empty
                <div class="text-muted small">Belum ada linimasa transaksi.</div>
            @endforelse
        </div>
    </div>
@endsection
