@extends('layouts.app')

@section('title', 'Sertifikat Digital')

@section('page-header')
    <x-page-header title="Sertifikat Digital" subtitle="Penerbitan, verifikasi, dan siklus hidup sertifikat kompetensi digital dengan PDF immutable dan QR Code.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Sertifikat Digital'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @if ($can['export'])
                <a href="{{ route('certificates.export', request()->query()) }}" class="btn btn-outline-secondary">
                    <i class="bi bi-download me-1"></i> Ekspor CSV
                </a>
            @endif
            @if ($can['issue'])
                <a href="{{ route('certificates.eligibility') }}" class="btn btn-outline-primary">
                    <i class="bi bi-clipboard-check me-1"></i> Cek Kelayakan
                </a>
                <a href="{{ route('certificates.issue.form') }}" class="btn btn-primary">
                    <i class="bi bi-patch-plus me-1"></i> Terbitkan Sertifikat
                </a>
            @endif
            @if ($can['templates'])
                <a href="{{ route('certificates.templates.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-layout-text-window-reverse me-1"></i> Template
                </a>
            @endif
            @if ($can['settings'])
                <a href="{{ route('certificates.settings.edit') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-gear me-1"></i> Pengaturan
                </a>
            @endif
            @if ($can['numbering'])
                <a href="{{ route('certificates.numbering.edit') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-123 me-1"></i> Penomoran
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('certificates._flash')

    <div class="row g-3 mb-3">
        @foreach ([
            ['label' => 'Total Sertifikat', 'value' => $stats['total'], 'icon' => 'bi-award', 'color' => 'primary'],
            ['label' => 'Diterbitkan', 'value' => $stats['issued'], 'icon' => 'bi-file-earmark-check', 'color' => 'info'],
            ['label' => 'Aktif', 'value' => $stats['active'], 'icon' => 'bi-patch-check', 'color' => 'success'],
            ['label' => 'Ditangguhkan', 'value' => $stats['suspended'], 'icon' => 'bi-pause-circle', 'color' => 'warning'],
            ['label' => 'Dicabut', 'value' => $stats['revoked'], 'icon' => 'bi-slash-circle', 'color' => 'danger'],
            ['label' => 'Kedaluwarsa', 'value' => $stats['expired'], 'icon' => 'bi-hourglass-bottom', 'color' => 'dark'],
            ['label' => 'Digantikan', 'value' => $stats['replaced'], 'icon' => 'bi-arrow-repeat', 'color' => 'secondary'],
        ] as $stat)
            <div class="col-6 col-md-3 col-xl">
                <div class="card sim-card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <div class="text-muted small">{{ $stat['label'] }}</div>
                                <div class="fs-4 fw-semibold">{{ $stat['value'] }}</div>
                            </div>
                            <i class="bi {{ $stat['icon'] }} fs-4 text-{{ $stat['color'] }}"></i>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold">Cari</label>
                    <input type="text" name="search" class="form-control" value="{{ $filters['search'] ?? '' }}" placeholder="Nomor sertifikat / nama asesi / NIK / nomor pendaftaran / skema">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold">Status</label>
                    <select name="status" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold">Skema</label>
                    <select name="scheme_id" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($schemes as $scheme)
                            <option value="{{ $scheme->id }}" @selected(($filters['scheme_id'] ?? '') == $scheme->id)>{{ $scheme->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold">Terbit Dari</label>
                    <input type="date" name="date_from" class="form-control" value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold">Terbit Sampai</label>
                    <input type="date" name="date_to" class="form-control" value="{{ $filters['date_to'] ?? '' }}">
                </div>
                <div class="col-6 col-md-2">
                    <button class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i> Filter</button>
                </div>
                <div class="col-6 col-md-2">
                    <a href="{{ route('certificates.index') }}" class="btn btn-outline-secondary w-100">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nomor Sertifikat</th>
                        <th>Pemegang</th>
                        <th>Skema</th>
                        <th>Berlaku</th>
                        <th>Status</th>
                        <th>Template</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($certificates as $certificate)
                        @php
                            $isExpiredByDate = in_array($certificate->status?->value, ['issued', 'active'], true)
                                && $certificate->valid_until !== null
                                && $certificate->valid_until->toDateString() < now('Asia/Jakarta')->toDateString();
                            $displayStatus = $isExpiredByDate ? \App\Enums\CertificateStatus::Expired : $certificate->status;
                        @endphp
                        <tr>
                            <td class="small">
                                <div class="fw-semibold font-monospace">{{ $certificate->certificate_number }}</div>
                                <div class="text-muted">{{ $certificate->issued_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') ?? '-' }} WIB</div>
                                @if ($certificate->replacement_of_certificate_id)
                                    <span class="badge text-bg-light border">Pengganti</span>
                                @endif
                            </td>
                            <td class="small">
                                <div class="fw-semibold">{{ $certificate->applicant?->name ?? '-' }}</div>
                                <div class="text-muted font-monospace">{{ $certificate->applicant?->nik ? substr($certificate->applicant->nik, 0, 4).'****'.substr($certificate->applicant->nik, -2) : '-' }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $certificate->scheme?->name ?? '-' }}</div>
                                <div class="text-muted">{{ $certificate->scheme?->code ?? '-' }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $certificate->valid_from?->format('d-m-Y') ?? '-' }}</div>
                                <div class="text-muted">s.d. {{ $certificate->valid_until?->format('d-m-Y') ?? '-' }}</div>
                            </td>
                            <td>
                                <span class="badge text-bg-{{ $displayStatus?->badgeClass() ?? 'secondary' }}">
                                    {{ $displayStatus?->label() ?? '-' }}
                                </span>
                            </td>
                            <td class="small">
                                <div>{{ $certificate->template?->name ?? '-' }}</div>
                                <div class="text-muted">v{{ $certificate->template_version ?? $certificate->template?->version ?? '-' }}</div>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('certificates.show', $certificate) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                                @if ($certificate->pdf_hash)
                                    <span class="badge text-bg-light border" title="PDF terkunci dengan SHA-256"><i class="bi bi-lock"></i></span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Belum ada sertifikat sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($certificates->hasPages())
            <div class="card-footer bg-transparent">
                {{ $certificates->links() }}
            </div>
        @endif
    </div>
@endsection
