@extends('layouts.app')

@section('title', 'Master Asesi')

@section('page-header')
    <x-page-header title="Master Asesi" subtitle="Kelola data induk asesi/peserta sertifikasi beserta profil, dokumen, dan riwayatnya.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Master Asesi'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @can('applicants.import')
                <a href="{{ route('applicants.import.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-upload me-1"></i> Impor CSV
                </a>
            @endcan
            @can('applicants.export')
                <a href="{{ route('applicants.export', request()->query()) }}" class="btn btn-outline-secondary">
                    <i class="bi bi-download me-1"></i> Ekspor CSV
                </a>
            @endcan
            @can('create', \App\Modules\ApplicantManagement\Models\Applicant::class)
                <a href="{{ route('applicants.create') }}" class="btn btn-primary">
                    <i class="bi bi-person-plus me-1"></i> Tambah Asesi
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('applicants.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-lg-3">
                    <label for="search" class="form-label small fw-semibold">Cari</label>
                    <input type="search" class="form-control" id="search" name="search"
                           value="{{ $filters['search'] ?? '' }}" placeholder="Nomor asesi, nama, NIK, atau email">
                </div>
                <div class="col-6 col-lg-2">
                    <label for="profile_status" class="form-label small fw-semibold">Status Profil</label>
                    <select class="form-select" id="profile_status" name="profile_status">
                        <option value="">Semua status</option>
                        @foreach ($profileStatuses as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['profile_status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label for="status" class="form-label small fw-semibold">Status Data</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">Semua status</option>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-1">
                    <label for="is_active" class="form-label small fw-semibold">Aktif</label>
                    <select class="form-select" id="is_active" name="is_active">
                        <option value="">Semua</option>
                        <option value="1" @selected(($filters['is_active'] ?? '') === '1')>Ya</option>
                        <option value="0" @selected(($filters['is_active'] ?? '') === '0')>Tidak</option>
                    </select>
                </div>
                <div class="col-6 col-lg-1">
                    <label for="scheme_id" class="form-label small fw-semibold">Skema</label>
                    <select class="form-select" id="scheme_id" name="scheme_id">
                        <option value="">Semua</option>
                        @foreach ($schemes as $scheme)
                            <option value="{{ $scheme->id }}" @selected((string) ($filters['scheme_id'] ?? '') === (string) $scheme->id)>{{ $scheme->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-1">
                    <label for="mitra_id" class="form-label small fw-semibold">Mitra</label>
                    <select class="form-select" id="mitra_id" name="mitra_id">
                        <option value="">Semua</option>
                        @foreach ($mitras as $mitra)
                            <option value="{{ $mitra->id }}" @selected((string) ($filters['mitra_id'] ?? '') === (string) $mitra->id)>{{ $mitra->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-lg-2">
                    <label for="education_level" class="form-label small fw-semibold">Pendidikan</label>
                    <select class="form-select" id="education_level" name="education_level">
                        <option value="">Semua</option>
                        @foreach ($educationLevels as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['education_level'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label for="employment_status" class="form-label small fw-semibold">Status Pekerjaan</label>
                    <select class="form-select" id="employment_status" name="employment_status">
                        <option value="">Semua</option>
                        @foreach ($employmentStatuses as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['employment_status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label for="registered_from" class="form-label small fw-semibold">Terdaftar Dari</label>
                    <input type="date" class="form-control" id="registered_from" name="registered_from" value="{{ $filters['registered_from'] ?? '' }}">
                </div>
                <div class="col-6 col-lg-2">
                    <label for="registered_to" class="form-label small fw-semibold">Sampai</label>
                    <input type="date" class="form-control" id="registered_to" name="registered_to" value="{{ $filters['registered_to'] ?? '' }}">
                </div>
                <div class="col-12 col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-funnel me-1"></i> Filter</button>
                    <a href="{{ route('applicants.index') }}" class="btn btn-outline-secondary" title="Reset filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Daftar Asesi</span>
            <span class="badge text-bg-light fw-normal">{{ $applicants->total() }} asesi</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sim-table">
                <thead>
                    <tr>
                        <th scope="col">No.</th>
                        <th scope="col">Foto</th>
                        <x-sort-header label="Nomor Asesi" column="applicant_number" />
                        <th scope="col">NIK (Disamarkan)</th>
                        <x-sort-header label="Nama" column="name" />
                        <th scope="col">Kontak</th>
                        <th scope="col">Pendidikan</th>
                        <th scope="col">Pendaftaran</th>
                        <x-sort-header label="Status Profil" column="profile_status" />
                        <th scope="col">Akun</th>
                        <th scope="col">Status Aktif</th>
                        <x-sort-header label="Dibuat" column="created_at" />
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($applicants as $applicant)
                        <tr>
                            <td class="text-muted">{{ $applicants->firstItem() + $loop->index }}</td>
                            <td>
                                @if ($applicant->photo_path)
                                    <span class="badge text-bg-light border" title="Foto tersimpan privat"><i class="bi bi-person-bounding-box"></i></span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td><span class="font-monospace small">{{ $applicant->applicant_number ?? '-' }}</span></td>
                            <td><span class="font-monospace small">{{ $applicant->maskedNik() ?? '-' }}</span></td>
                            <td>
                                <a href="{{ route('applicants.show', $applicant) }}" class="fw-semibold text-decoration-none">{{ $applicant->name }}</a>
                                <div class="small text-muted">{{ $applicant->email ?: '-' }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $applicant->phone ?: '-' }}</div>
                                <div class="text-muted">{{ $applicant->city ?: '-' }}, {{ $applicant->province ?: '-' }}</div>
                            </td>
                            <td class="small">
                                {{ $applicant->education_level ?: '-' }}
                                @if ($applicant->occupation)
                                    <div class="text-muted">{{ $applicant->occupation }}</div>
                                @endif
                            </td>
                            <td class="small">
                                <span class="badge text-bg-light">{{ $applicant->registrations_count }} pendaftaran</span>
                                <div class="text-muted mt-1">{{ $applicant->documents_count }} dokumen</div>
                            </td>
                            <td>
                                @if ($applicant->profile_status)
                                    <span class="badge text-bg-{{ $applicant->profile_status->tone() }}">{{ $applicant->profile_status->label() }}</span>
                                @else
                                    <span class="badge text-bg-secondary">-</span>
                                @endif
                                @if ($applicant->identity_change_requests_count > 0)
                                    <div class="small text-muted mt-1">{{ $applicant->identity_change_requests_count }} permintaan identitas</div>
                                @endif
                            </td>
                            <td class="small">
                                @if ($applicant->user)
                                    <div>{{ $applicant->user->name }}</div>
                                    <div class="text-muted">{{ $applicant->user->email }}</div>
                                    <span class="badge text-bg-{{ $applicant->user->is_active ? 'success' : 'dark' }}">{{ $applicant->user->is_active ? 'Akun Aktif' : 'Akun Nonaktif' }}</span>
                                @else
                                    <span class="text-muted">Tanpa akun</span>
                                @endif
                            </td>
                            <td>
                                @if ($applicant->is_active)
                                    <span class="badge text-bg-success">Aktif</span>
                                @else
                                    <span class="badge text-bg-dark">Tidak Aktif</span>
                                @endif
                            </td>
                            <td class="small">{{ $applicant->created_at?->format('d-m-Y') ?? '-' }}</td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('applicants.show', $applicant) }}" class="btn btn-outline-secondary" title="Detail">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    @can('update', $applicant)
                                        <a href="{{ route('applicants.edit', $applicant) }}" class="btn btn-outline-secondary" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="13" class="text-center text-muted py-5">
                                <i class="bi bi-person-vcard fs-2 d-block mb-2"></i>
                                Data asesi belum tersedia atau tidak sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($applicants->hasPages())
            <div class="card-footer bg-white">
                {{ $applicants->links() }}
            </div>
        @endif
    </div>
@endsection
