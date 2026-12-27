@extends('layouts.app')

@section('title', 'Manajemen Asesor')

@section('page-header')
    <x-page-header title="Manajemen Asesor" subtitle="Kelola profil, kualifikasi, kewenangan skema, dokumen, dan status asesor.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Manajemen Asesor'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @can('import', \App\Modules\UserManagement\Models\Assessor::class)
                <a href="{{ route('assessors.import.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-upload me-1"></i> Import Asesor
                </a>
            @endcan
            @can('create', \App\Modules\UserManagement\Models\Assessor::class)
                <a href="{{ route('assessors.create') }}" class="btn btn-primary">
                    <i class="bi bi-person-plus me-1"></i> Tambah Asesor
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('assessors.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-lg-4">
                    <label for="search" class="form-label small fw-semibold">Cari</label>
                    <input type="search" class="form-control" id="search" name="search"
                           value="{{ $filters['search'] ?? '' }}" placeholder="Nama, gelar, nomor registrasi, NIK, email, telepon">
                </div>
                <div class="col-6 col-lg-2">
                    <label for="status" class="form-label small fw-semibold">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">Semua status</option>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label for="mitra_id" class="form-label small fw-semibold">Mitra</label>
                    <select class="form-select" id="mitra_id" name="mitra_id">
                        <option value="">Semua mitra</option>
                        @foreach ($mitraOptions as $mitra)
                            <option value="{{ $mitra->id }}" @selected((string) ($filters['mitra_id'] ?? '') === (string) $mitra->id)>
                                {{ $mitra->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label for="tuk_id" class="form-label small fw-semibold">TUK</label>
                    <select class="form-select" id="tuk_id" name="tuk_id">
                        <option value="">Semua TUK</option>
                        @foreach ($tukOptions as $tuk)
                            <option value="{{ $tuk->id }}" @selected((string) ($filters['tuk_id'] ?? '') === (string) $tuk->id)>
                                {{ $tuk->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-funnel me-1"></i> Filter</button>
                    <a href="{{ route('assessors.index') }}" class="btn btn-outline-secondary" title="Reset filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Daftar Asesor</span>
            <span class="badge text-bg-light fw-normal">{{ $assessors->total() }} asesor</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sim-table">
                <thead>
                    <tr>
                        <th scope="col">No.</th>
                        <x-sort-header label="Nama Asesor" column="name" />
                        <x-sort-header label="Registrasi" column="registration_number" />
                        <th scope="col">Akun</th>
                        <th scope="col">Mitra / TUK</th>
                        <th scope="col" class="text-center">Kualifikasi</th>
                        <th scope="col" class="text-center">Skema</th>
                        <x-sort-header label="Status" column="status" />
                        <x-sort-header label="Sertifikat s.d." column="certificate_expires_at" />
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($assessors as $assessor)
                        <tr>
                            <td class="text-muted">{{ $assessors->firstItem() + $loop->index }}</td>
                            <td>
                                <a href="{{ route('assessors.show', $assessor) }}" class="fw-semibold text-decoration-none">
                                    {{ $assessor->name }}
                                </a>
                                <div class="small text-muted">{{ $assessor->title ?: 'Gelar belum diisi' }}</div>
                            </td>
                            <td class="small font-monospace">{{ $assessor->registration_number }}</td>
                            <td class="small">
                                @if ($assessor->user)
                                    <div>{{ $assessor->user->name }}</div>
                                    <div class="text-muted">{{ $assessor->user->email }}</div>
                                @else
                                    <span class="text-muted">Belum terhubung</span>
                                @endif
                            </td>
                            <td class="small">
                                <div>{{ $assessor->mitra?->name ?? '-' }}</div>
                                <div class="text-muted">{{ $assessor->tuk?->name ?? 'TUK belum ditentukan' }}</div>
                            </td>
                            <td class="small text-center">{{ $assessor->qualifications_count }}</td>
                            <td class="small text-center">{{ $assessor->assessor_schemes_count }}</td>
                            <td><x-assessor-status :status="$assessor->status" /></td>
                            <td class="small text-nowrap">{{ $assessor->certificate_expires_at?->format('d-m-Y') ?? '-' }}</td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('assessors.show', $assessor) }}" class="btn btn-outline-secondary" title="Detail">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    @can('update', $assessor)
                                        <a href="{{ route('assessors.edit', $assessor) }}" class="btn btn-outline-secondary" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    @endcan
                                    <a href="{{ route('assessors.qualifications.index', $assessor) }}" class="btn btn-outline-secondary" title="Kualifikasi">
                                        <i class="bi bi-patch-check"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted py-5">
                                <i class="bi bi-person-badge fs-2 d-block mb-2"></i>
                                Data asesor belum tersedia atau tidak sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($assessors->hasPages())
            <div class="card-footer bg-white">
                {{ $assessors->links() }}
            </div>
        @endif
    </div>
@endsection
