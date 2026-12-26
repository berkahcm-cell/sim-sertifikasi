@extends('layouts.app')

@section('title', 'Keputusan Sertifikasi')

@section('page-header')
    <x-page-header title="Keputusan Sertifikasi" subtitle="Keputusan sertifikasi hanya dapat dicetak sebagai dokumen administrasi jika sudah final dan diratifikasi (kompeten/belum kompeten) pada versi berlaku.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.assessment-admin.dashboard')],
                ['label' => 'Keputusan Sertifikasi'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.assessment-admin.documents.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-folder2-open me-1"></i> Administrasi Asesmen</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="alert alert-info small" role="alert">
        <i class="bi bi-shield-lock me-1"></i>
        Draf atau keputusan yang belum diratifikasi tidak dapat dicetak. Keputusan final dan berlaku mengikuti hasil review serta ratifikasi Sprint 19.
    </div>

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.assessment-admin.decisions.index') }}" class="row g-2 align-items-end">
                @include('certification-administration.partials.schedule-filters', ['filters' => $filters, 'options' => $options, 'showStatus' => false, 'showAssessor' => false])
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold" for="decision-status">Status Keputusan</label>
                    <select id="decision-status" name="decision_status" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($statusOptions as $value => $label)
                            <option value="{{ $value }}" @selected(($extra['decision_status'] ?? null) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                    <a href="{{ route('admin.assessment-admin.decisions.index') }}" class="btn btn-outline-secondary" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    @php $canPrint = auth()->user()?->can('assessment-admin.decisions.print') ?? false; @endphp
    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-check2-square me-1"></i> Daftar Keputusan Sertifikasi</span>
            <span class="badge text-bg-light border">Total {{ $decisions->total() }} keputusan</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nomor Keputusan</th>
                        <th>Asesi / Pendaftaran</th>
                        <th>Skema</th>
                        <th>TUK / Mitra</th>
                        <th>Status</th>
                        <th>Ditetapkan</th>
                        <th>Berlaku</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($decisions as $decision)
                        @php
                            $applicant = $decision->applicant ?? $decision->registration?->applicant;
                            $status = $decision->decision_status;
                            $printable = (bool) $decision->is_current
                                && in_array($status?->value, ['competent', 'not_yet_competent'], true)
                                && $decision->decided_at !== null
                                && $decision->decided_by !== null;
                            $deciderName = $decision->decided_by_name ?: ($decision->decider?->name ?? '-');
                        @endphp
                        <tr>
                            <td class="small fw-semibold">
                                {{ $decision->decision_number ?: '#'.$decision->id }}
                                <div class="text-muted fw-normal">Versi {{ $decision->version_number }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $applicant?->name ?? '-' }}</div>
                                <div class="text-muted">{{ $decision->registration?->registration_number ?? '-' }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $decision->scheme?->name ?? '-' }}</div>
                                <div class="text-muted">Versi skema {{ $decision->schemeVersion?->version ?? '-' }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $decision->tuk?->name ?? '-' }}</div>
                                <div class="text-muted">{{ $decision->mitra?->name ?? '-' }}</div>
                            </td>
                            <td class="small">
                                @if ($status)
                                    <span class="badge text-bg-{{ $status->badgeClass() }}">{{ $status->label() }}</span>
                                @else
                                    -
                                @endif
                                @if ($decision->is_current)
                                    <div class="mt-1"><span class="badge text-bg-success">Berlaku</span></div>
                                @else
                                    <div class="mt-1"><span class="badge text-bg-secondary">Tidak Berlaku</span></div>
                                @endif
                            </td>
                            <td class="small">
                                <div>{{ $decision->decided_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') ?? '-' }}</div>
                                <div class="text-muted">{{ $deciderName }}</div>
                            </td>
                            <td class="small">
                                <div>Efektif: {{ $decision->effective_date?->format('d-m-Y') ?? '-' }}</div>
                                <div class="text-muted">Sampai: {{ $decision->expiry_date?->format('d-m-Y') ?? '-' }}</div>
                            </td>
                            <td class="small">
                                <div class="d-flex flex-wrap gap-1">
                                    @if ($printable)
                                        <a href="{{ route('admin.assessment-admin.decisions.show', $decision->id) }}" class="btn btn-outline-primary btn-sm">Detail</a>
                                        @if ($canPrint)
                                            <a href="{{ route('admin.assessment-admin.decisions.print', $decision->id) }}" class="btn btn-outline-secondary btn-sm">Cetak</a>
                                            <a href="{{ route('admin.assessment-admin.decisions.pdf', $decision->id) }}" class="btn btn-outline-danger btn-sm">PDF</a>
<a href="{{ route('admin.assessment-admin.decisions.docx', $decision->id) }}" class="btn btn-outline-primary btn-sm">DOCX</a>
                                        @endif
                                    @else
                                        <span class="badge text-bg-warning">Belum final/diratifikasi</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Belum ada keputusan sertifikasi dalam lingkup dan filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($decisions->hasPages())
            <div class="card-footer bg-white">{{ $decisions->links() }}</div>
        @endif
    </div>
@endsection
