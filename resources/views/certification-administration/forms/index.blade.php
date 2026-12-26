@extends('layouts.app')

@section('title', 'Formulir Pelaksanaan Asesmen')

@section('page-header')
    <x-page-header title="Formulir Pelaksanaan Asesmen" subtitle="11 jenis formulir internal yang dihasilkan dari snapshot instrumen pelaksanaan Sprint 17 beserta jawaban dan catatan asesi/asesor.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.assessment-admin.dashboard')],
                ['label' => 'Formulir Pelaksanaan Asesmen'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.assessment-admin.forms.index') }}" class="row g-2 align-items-end">
                @include('certification-administration.partials.schedule-filters', ['filters' => $filters, 'options' => $options, 'showStatus' => true])
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-semibold" for="form-type">Jenis Formulir</label>
                    <select id="form-type" name="form_type" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($formTypes as $value => $label)
                            <option value="{{ $value }}" @selected(($extra['form_type'] ?? null) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                    <a href="{{ route('admin.assessment-admin.forms.index') }}" class="btn btn-outline-secondary" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    @php $canPrint = auth()->user()?->can('assessment-admin.forms.print') ?? false; @endphp
    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-ui-checks me-1"></i> Formulir dari Snapshot Instrumen</span>
            <span class="badge text-bg-light border">Total {{ $items->total() }} formulir</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Jenis Formulir</th>
                        <th>Kode / Judul Instrumen</th>
                        <th>Asesi / Pelaksanaan</th>
                        <th>Skema / Unit</th>
                        <th>Jadwal / Asesor</th>
                        <th>Kelengkapan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        @php
                            $snapshot = (array) $item->instrument_snapshot;
                            $execution = $item->execution;
                            $type = (string) ($snapshot['type'] ?? 'other');
                            $typeLabel = $formTypes[$type] ?? ucfirst($type);
                            $applicantName = $execution?->applicant?->name ?? $execution?->registration?->applicant?->name ?? '-';
                        @endphp
                        <tr>
                            <td class="small fw-semibold">{{ $typeLabel }}</td>
                            <td class="small">
                                <div>{{ $snapshot['code'] ?? '-' }}</div>
                                <div class="text-muted">{{ $snapshot['title'] ?? '-' }} (v{{ $snapshot['version'] ?? $item->instrument_version ?? '-' }})</div>
                            </td>
                            <td class="small">
                                <div>{{ $applicantName }}</div>
                                <div class="text-muted">{{ $execution?->execution_number ?? '-' }} &middot; {{ $execution?->registration?->registration_number ?? '-' }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $execution?->scheme?->name ?? '-' }}</div>
                                <div class="text-muted">{{ trim(($snapshot['unit']['code'] ?? '').' '.($snapshot['unit']['title'] ?? '')) ?: '-' }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $execution?->schedule?->schedule_number ?? '-' }} &middot; {{ $execution?->schedule?->assessment_date?->format('d-m-Y') ?? '-' }}</div>
                                <div class="text-muted">{{ $execution?->assessor?->user?->name ?? $execution?->assessor?->name ?? '-' }}</div>
                            </td>
                            <td class="small">
                                <span class="badge text-bg-{{ $item->isComplete() ? 'success' : 'warning' }}">{{ $item->isComplete() ? 'Lengkap' : 'Belum lengkap' }}</span>
                            </td>
                            <td class="small">
                                <div class="d-flex flex-wrap gap-1">
                                    @if (auth()->user()?->can('assessment-admin.forms.view'))
                                        <a href="{{ route('admin.assessment-admin.forms.show', $item->id) }}" class="btn btn-outline-primary btn-sm">Lihat</a>
                                    @endif
                                    @if ($canPrint)
                                        <a href="{{ route('admin.assessment-admin.forms.print', $item->id) }}" class="btn btn-outline-secondary btn-sm">Cetak</a>
                                        <a href="{{ route('admin.assessment-admin.forms.pdf', $item->id) }}" class="btn btn-outline-danger btn-sm">PDF</a>
<a href="{{ route('admin.assessment-admin.forms.docx', $item->id) }}" class="btn btn-outline-primary btn-sm">DOCX</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada formulir pelaksanaan dalam lingkup dan filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($items->hasPages())
            <div class="card-footer bg-white">{{ $items->links() }}</div>
        @endif
    </div>
@endsection
