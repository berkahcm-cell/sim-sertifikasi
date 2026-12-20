@extends('layouts.app')

@section('title', 'Kelayakan Penerbitan Sertifikat')

@section('page-header')
    <x-page-header title="Kelayakan Penerbitan Sertifikat" subtitle="Dua belas pemeriksaan otomatis sebelum sertifikat digital dapat diterbitkan dari keputusan final Kompeten yang aktif.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Sertifikat Digital', 'url' => route('certificates.index')],
                ['label' => 'Kelayakan'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('certificates.issue.form', array_filter(['registration_id' => $selectedRegistrationId, 'template_id' => $selectedTemplateId])) }}" class="btn btn-primary">
                <i class="bi bi-patch-plus me-1"></i> Buka Form Penerbitan
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('certificates._flash')

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('certificates.eligibility') }}" class="row g-2 align-items-end">
                <div class="col-12 col-md-6">
                    <label class="form-label small fw-semibold">Pendaftaran Terverifikasi</label>
                    <select name="registration_id" class="form-select">
                        <option value="">Pilih pendaftaran...</option>
                        @foreach ($registrations as $reg)
                            <option value="{{ $reg->id }}" @selected($selectedRegistrationId == $reg->id)>
                                {{ $reg->registration_number }} — {{ $reg->applicant?->name ?? '-' }} — {{ $reg->scheme?->name ?? '-' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold">Template (opsional)</label>
                    <select name="template_id" class="form-select">
                        <option value="">Gunakan template default</option>
                        @foreach ($templates as $template)
                            <option value="{{ $template->id }}" @selected($selectedTemplateId == $template->id)>
                                {{ $template->name }} (v{{ $template->version }}){{ $template->is_default ? ' — Default' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2">
                    <button class="btn btn-primary w-100"><i class="bi bi-search me-1"></i> Periksa</button>
                </div>
            </form>
        </div>
    </div>

    @if ($registration && $result)
        <div class="alert alert-{{ $result->eligible ? 'success' : 'danger' }}">
            <div class="fw-semibold">
                @if ($result->eligible)
                    <i class="bi bi-check-circle me-1"></i> Pendaftaran {{ $registration->registration_number }} layak diterbitkan sertifikat ({{ $result->passed }}/{{ $result->total }} pemeriksaan lulus).
                @else
                    <i class="bi bi-x-circle me-1"></i> Pendaftaran {{ $registration->registration_number }} belum layak diterbitkan ({{ $result->passed }}/{{ $result->total }} pemeriksaan lulus).
                @endif
            </div>
            @if (! $result->eligible)
                <ul class="mb-0 mt-2 small">
                    @foreach ($result->reasons as $reason)
                        <li>{{ $reason }}</li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="card sim-card">
            <div class="card-header bg-transparent fw-semibold">Rincian 12 Pemeriksaan Kelayakan</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 56px;">#</th>
                            <th>Pemeriksaan</th>
                            <th style="width: 170px;">Hasil</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($result->checks as $index => $check)
                            <tr>
                                <td class="text-muted">{{ $index + 1 }}</td>
                                <td class="small">
                                    <div class="fw-semibold">{{ $check['label'] }}</div>
                                    <div class="text-muted font-monospace">{{ $check['key'] }}</div>
                                </td>
                                <td>
                                    <span class="badge text-bg-{{ $check['status']->badgeClass() }}">{{ $check['status']->label() }}</span>
                                </td>
                                <td class="small">{{ $check['message'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @elseif (! $selectedRegistrationId)
        <div class="alert alert-info small mb-0">
            <i class="bi bi-info-circle me-1"></i>
            Pilih pendaftaran terverifikasi untuk menjalankan 12 pemeriksaan kelayakan. Penerbitan hanya mungkin dari keputusan sertifikasi final berstatus Kompeten yang aktif dan terotorisasi.
        </div>
    @else
        <div class="alert alert-warning small mb-0">Pendaftaran tidak ditemukan.</div>
    @endif
@endsection
