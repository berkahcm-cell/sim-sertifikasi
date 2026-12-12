@extends('layouts.app')

@section('title', 'Pemeriksaan APL-01')

@section('page-header')
    <x-page-header title="Pemeriksaan APL-01" subtitle="Kelola formulir permohonan sertifikasi yang masuk sesuai kewenangan Anda.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Pemeriksaan APL-01'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @can('apl01.manage_requirements')
                <a href="{{ route('apl01.requirements.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-list-check me-1"></i> Persyaratan APL-01
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('apl01.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-lg-3">
                    <label for="search" class="form-label small fw-semibold">Cari</label>
                    <input type="search" class="form-control" id="search" name="search"
                           value="{{ $filters['search'] ?? '' }}" placeholder="Nomor formulir, pendaftaran, atau nama asesi">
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
                    <label for="scheme_id" class="form-label small fw-semibold">Skema</label>
                    <select class="form-select" id="scheme_id" name="scheme_id">
                        <option value="">Semua skema</option>
                        @foreach ($schemes as $scheme)
                            <option value="{{ $scheme->id }}" @selected((string) ($filters['scheme_id'] ?? '') === (string) $scheme->id)>{{ $scheme->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label for="mitra_id" class="form-label small fw-semibold">Mitra</label>
                    <select class="form-select" id="mitra_id" name="mitra_id">
                        <option value="">Semua mitra</option>
                        @foreach ($mitras as $mitra)
                            <option value="{{ $mitra->id }}" @selected((string) ($filters['mitra_id'] ?? '') === (string) $mitra->id)>{{ $mitra->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label for="tuk_id" class="form-label small fw-semibold">TUK</label>
                    <select class="form-select" id="tuk_id" name="tuk_id">
                        <option value="">Semua TUK</option>
                        @foreach ($tuks as $tuk)
                            <option value="{{ $tuk->id }}" @selected((string) ($filters['tuk_id'] ?? '') === (string) $tuk->id)>{{ $tuk->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label for="date_from" class="form-label small fw-semibold">Dari Tanggal</label>
                    <input type="date" class="form-control" id="date_from" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div class="col-6 col-lg-2">
                    <label for="date_to" class="form-label small fw-semibold">Sampai Tanggal</label>
                    <input type="date" class="form-control" id="date_to" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
                </div>
                <div class="col-12 col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-funnel me-1"></i> Filter</button>
                    <a href="{{ route('apl01.index') }}" class="btn btn-outline-secondary" title="Reset filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Formulir APL-01</span>
            <span class="badge text-bg-light fw-normal">{{ $forms->total() }} formulir</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sim-table">
                <thead>
                    <tr>
                        <th scope="col">Nomor Formulir</th>
                        <th scope="col">Asesi</th>
                        <th scope="col">Skema</th>
                        <th scope="col">Mitra / TUK</th>
                        <th scope="col">Diajukan</th>
                        <th scope="col">Status APL-01</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($forms as $form)
                        <tr>
                            <td>
                                <div class="font-monospace small fw-semibold">{{ $form->displayNumber() }}</div>
                                <div class="small text-muted font-monospace">{{ $form->registration?->registration_number }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $form->registration?->applicant?->name ?? '-' }}</div>
                                <div class="small text-muted font-monospace">{{ $form->registration?->applicant?->maskedNik() ?? '-' }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $form->registration?->scheme?->name ?? '-' }}</div>
                                <div class="text-muted font-monospace">{{ $form->registration?->scheme?->code }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $form->registration?->mitra?->name ?? '-' }}</div>
                                <div class="text-muted">{{ $form->registration?->tuk?->name ?? '-' }}</div>
                            </td>
                            <td class="small">{{ $form->submitted_at?->format('d-m-Y H:i') ?? '-' }}</td>
                            <td><x-apl01-status :status="$form->status" /></td>
                            <td class="text-end">
                                <a href="{{ route('apl01.show', $form) }}" class="btn btn-sm btn-outline-secondary" title="Detail">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="bi bi-file-earmark-x fs-2 d-block mb-2"></i>
                                Tidak ada formulir APL-01 yang sesuai filter atau kewenangan Anda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($forms->hasPages())
            <div class="card-footer bg-white">{{ $forms->links() }}</div>
        @endif
    </div>
@endsection
