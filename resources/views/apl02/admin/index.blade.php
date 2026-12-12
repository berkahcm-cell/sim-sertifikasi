@extends('layouts.app')

@section('title', 'Monitoring APL-02')

@section('page-header')
    <x-page-header title="Monitoring APL-02" subtitle="Pemeriksaan kelengkapan administratif formulir asesmen mandiri. Bukan keputusan kompetensi final.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'APL-02'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('apl02.index') }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold" for="search">Pencarian</label>
                    <input type="text" class="form-control form-control-sm" id="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Nomor formulir, nomor pendaftaran, atau nama Asesi">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold" for="status">Status</label>
                    <select class="form-select form-select-sm" id="status" name="status">
                        <option value="">Semua status</option>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold" for="scheme_id">Skema</label>
                    <select class="form-select form-select-sm" id="scheme_id" name="scheme_id">
                        <option value="">Semua skema</option>
                        @foreach ($schemes as $scheme)
                            <option value="{{ $scheme->id }}" @selected((int) ($filters['scheme_id'] ?? 0) === $scheme->id)>{{ $scheme->code }} - {{ $scheme->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold" for="mitra_id">Mitra</label>
                    <select class="form-select form-select-sm" id="mitra_id" name="mitra_id">
                        <option value="">Semua mitra</option>
                        @foreach ($mitras as $mitra)
                            <option value="{{ $mitra->id }}" @selected((int) ($filters['mitra_id'] ?? 0) === $mitra->id)>{{ $mitra->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold" for="tuk_id">TUK</label>
                    <select class="form-select form-select-sm" id="tuk_id" name="tuk_id">
                        <option value="">Semua TUK</option>
                        @foreach ($tuks as $tuk)
                            <option value="{{ $tuk->id }}" @selected((int) ($filters['tuk_id'] ?? 0) === $tuk->id)>{{ $tuk->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold" for="date_from">Dari Tanggal</label>
                    <input type="date" class="form-control form-control-sm" id="date_from" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold" for="date_to">Sampai Tanggal</label>
                    <input type="date" class="form-control form-control-sm" id="date_to" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-search me-1"></i> Filter</button>
                    <a href="{{ route('apl02.index') }}" class="btn btn-sm btn-outline-secondary w-100">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Daftar APL-02</span>
            <span class="badge text-bg-light fw-normal">{{ $forms->total() }} formulir</span>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Nomor Formulir</th>
                        <th scope="col">Asesi</th>
                        <th scope="col">Skema</th>
                        <th scope="col">Mitra / TUK</th>
                        <th scope="col">Status</th>
                        <th scope="col">Diajukan</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($forms as $form)
                        <tr>
                            <td class="small">
                                <div class="font-monospace fw-semibold">{{ $form->displayNumber() }}</div>
                                <div class="text-muted">{{ $form->registration?->registration_number }}</div>
                            </td>
                            <td class="small">
                                <div class="fw-semibold">{{ $form->registration?->applicant?->name ?? $form->applicant?->name ?? '-' }}</div>
                                <div class="text-muted font-monospace">{{ $form->applicant?->maskedNik() ?? $form->registration?->applicant?->maskedNik() ?? '-' }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $form->registration?->scheme?->name ?? '-' }}</div>
                                <div class="text-muted font-monospace">{{ $form->registration?->scheme?->code }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $form->registration?->mitra?->name ?? '-' }}</div>
                                <div class="text-muted">{{ $form->registration?->tuk?->name ?? '-' }}</div>
                            </td>
                            <td><x-apl02-status :status="$form->status" /></td>
                            <td class="small text-muted">{{ $form->submitted_at?->format('d-m-Y H:i') ?? '-' }}</td>
                            <td class="text-end">
                                <a href="{{ route('apl02.show', $form) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye me-1"></i> Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4 small">Belum ada formulir APL-02 sesuai filter.</td>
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
