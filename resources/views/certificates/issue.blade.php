@extends('layouts.app')

@section('title', 'Terbitkan Sertifikat Digital')

@section('page-header')
    <x-page-header title="Terbitkan Sertifikat Digital" subtitle="Periksa kelayakan terlebih dahulu, lalu terbitkan sertifikat dengan penomoran unik, snapshot immutable, QR Code, dan PDF terkunci SHA-256.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Sertifikat Digital', 'url' => route('certificates.index')],
                ['label' => 'Terbitkan'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    @include('certificates._flash')

    <div class="card sim-card mb-3">
        <div class="card-header bg-transparent fw-semibold">1. Pilih Pendaftaran dan Template</div>
        <div class="card-body">
            <form method="GET" action="{{ route('certificates.issue.form') }}" class="row g-2 align-items-end">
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
                    <label class="form-label small fw-semibold">Template Aktif (opsional)</label>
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
                    <button class="btn btn-outline-primary w-100"><i class="bi bi-clipboard-check me-1"></i> Periksa Kelayakan</button>
                </div>
            </form>
        </div>
    </div>

    @if ($registration && $result)
        <div class="card sim-card mb-3">
            <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                <span class="fw-semibold">2. Hasil Pemeriksaan Kelayakan ({{ $result->passed }}/{{ $result->total }})</span>
                <span class="badge text-bg-{{ $result->eligible ? 'success' : 'danger' }}">{{ $result->eligible ? 'Layak' : 'Belum Layak' }}</span>
            </div>
            <div class="card-body">
                <div class="row g-2 small mb-3">
                    <div class="col-md-4"><span class="text-muted">Pendaftaran:</span> <span class="fw-semibold">{{ $registration->registration_number }}</span></div>
                    <div class="col-md-4"><span class="text-muted">Asesi:</span> <span class="fw-semibold">{{ $registration->applicant?->name ?? '-' }}</span></div>
                    <div class="col-md-4"><span class="text-muted">Skema:</span> <span class="fw-semibold">{{ $registration->scheme?->name ?? '-' }}</span></div>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 48px;">#</th>
                                <th>Pemeriksaan</th>
                                <th style="width: 150px;">Hasil</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($result->checks as $index => $check)
                                <tr>
                                    <td class="text-muted">{{ $index + 1 }}</td>
                                    <td class="small fw-semibold">{{ $check['label'] }}</td>
                                    <td><span class="badge text-bg-{{ $check['status']->badgeClass() }}">{{ $check['status']->label() }}</span></td>
                                    <td class="small">{{ $check['message'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @if ($result->eligible)
            <div class="card sim-card">
                <div class="card-header bg-transparent fw-semibold">3. Terbitkan Sertifikat</div>
                <div class="card-body">
                    <div class="alert alert-warning small">
                        <i class="bi bi-shield-lock me-1"></i>
                        Setelah diterbitkan, snapshot data, nomor sertifikat, QR Code, dan PDF dikunci. Perubahan data master di kemudian hari tidak mengubah dokumen; gunakan alur penggantian bila diperlukan.
                    </div>
                    <form method="POST" action="{{ route('certificates.issue') }}" class="row g-3">
                        @csrf
                        <input type="hidden" name="registration_id" value="{{ $selectedRegistrationId }}">
                        <input type="hidden" name="template_id" value="{{ $selectedTemplateId }}">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Mulai Berlaku</label>
                            <input type="date" name="valid_from" class="form-control @error('valid_from') is-invalid @enderror" value="{{ old('valid_from', now('Asia/Jakarta')->toDateString()) }}">
                            @error('valid_from') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Akhir Berlaku</label>
                            <input type="date" name="valid_until" class="form-control @error('valid_until') is-invalid @enderror" value="{{ old('valid_until', now('Asia/Jakarta')->addYears((int) config('sim_serti.certificate_default_validity_years', 3))->toDateString()) }}">
                            @error('valid_until') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Catatan Penerbitan (opsional)</label>
                            <input type="text" name="reason" class="form-control" maxlength="1000" value="{{ old('reason') }}">
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary" onclick="return confirm('Terbitkan sertifikat digital? Snapshot dan PDF akan dikunci secara permanen.')">
                                <i class="bi bi-patch-plus me-1"></i> Terbitkan Sertifikat
                            </button>
                            <a href="{{ route('certificates.index') }}" class="btn btn-outline-secondary ms-2">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        @else
            <div class="alert alert-danger">
                <div class="fw-semibold mb-1">Penerbitan diblokir karena pemeriksaan berikut belum lulus:</div>
                <ul class="mb-0 small">
                    @foreach ($result->reasons as $reason)
                        <li>{{ $reason }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    @elseif ($selectedRegistrationId)
        <div class="alert alert-warning small">Pendaftaran tidak ditemukan.</div>
    @else
        <div class="alert alert-info small mb-0">
            <i class="bi bi-info-circle me-1"></i>
            Pilih pendaftaran terverifikasi lalu periksa kelayakan sebelum menerbitkan sertifikat.
        </div>
    @endif
@endsection
