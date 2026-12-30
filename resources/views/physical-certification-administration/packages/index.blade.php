@extends('layouts.app')

@section('title', 'Paket Laporan Fisik')

@section('page-header')
    <x-page-header title="Paket Laporan Fisik" subtitle="Susun paket administrasi kegiatan atau laporan hasil pelaksanaan sertifikasi, periksa kelengkapan, cetak PDF gabungan, dan arsipkan.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.physical-admin.dashboard')],
                ['label' => 'Paket Laporan Fisik'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <div class="alert alert-secondary small">
        <i class="bi bi-shield-exclamation me-1"></i>
        Paket final hanya memuat dokumen berstatus final/dicetak/diarsipkan. Dokumen draft, belum disetujui, atau dibatalkan otomatis dikecualikan dengan peringatan eksplisit.
    </div>

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.physical-admin.packages.index') }}" class="row g-2 align-items-end">
                @include('physical-certification-administration.partials.filters', ['filters' => $filters, 'options' => $options, 'showStatus' => false])
                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                    <a href="{{ route('admin.physical-admin.packages.index') }}" class="btn btn-outline-secondary" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    @if (auth()->user()?->can('physical-admin.packages.manage'))
        <div class="card sim-card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-plus-circle me-1"></i> Buat Draf Paket Laporan</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.physical-admin.packages.store') }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-12 col-md-5">
                        <label class="form-label small fw-semibold" for="pkg-schedule">Kegiatan</label>
                        <select id="pkg-schedule" name="assessment_schedule_id" class="form-select" required>
                            <option value="">Pilih kegiatan...</option>
                            @foreach ($activities as $activity)
                                <option value="{{ $activity->id }}">{{ $activity->schedule_number ?: '#'.$activity->id }} &middot; {{ $activity->title ?: $activity->scheme?->name }} &middot; {{ $activity->assessment_date?->format('d-m-Y') }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label small fw-semibold" for="pkg-type">Jenis Paket</label>
                        <select id="pkg-type" name="package_type" class="form-select" required>
                            @foreach ($packageTypes as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-2">
                        <label class="form-label small fw-semibold" for="pkg-title">Judul (opsional)</label>
                        <input id="pkg-title" type="text" name="title" class="form-control" maxlength="200">
                    </div>
                    <div class="col-12 col-md-2">
                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-folder-plus me-1"></i> Buat Draf</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-folder2-open me-1"></i> Daftar Paket</span>
            <span class="badge text-bg-light border">Total {{ $packages->total() }} paket</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Judul / Nomor</th><th>Jenis</th><th>Kegiatan / TUK</th><th>Status</th><th>Item</th><th>Peringatan</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse ($packages as $package)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $package->title }}</div>
                                <div class="small text-muted">{{ $package->package_number ?: 'Belum bernomor' }}</div>
                            </td>
                            <td class="small">{{ \App\Modules\PhysicalCertificationAdministration\Support\PackageType::tryFrom($package->package_type)?->label() ?? $package->package_type }}</td>
                            <td class="small">
                                <div>{{ $package->schedule?->schedule_number ?? '-' }}</div>
                                <div class="text-muted">{{ $package->tuk?->name ?? '-' }} &middot; {{ $package->scheme?->name ?? '-' }}</div>
                            </td>
                            <td>
                                @php $badge = in_array($package->status, ['final', 'archived'], true) ? 'success' : 'secondary'; @endphp
                                <span class="badge text-bg-{{ $badge }}">{{ ucfirst($package->status) }}</span>
                            </td>
                            <td class="small">{{ $package->items->where('include', true)->count() }} disertakan / {{ $package->items->count() }} total</td>
                            <td class="small">
                                @if (! empty($package->warnings))
                                    <span class="text-danger">{{ count($package->warnings) }} peringatan</span>
                                @else
                                    <span class="text-success">Lengkap</span>
                                @endif
                            </td>
                            <td><a href="{{ route('admin.physical-admin.packages.show', $package->id) }}" class="btn btn-outline-primary btn-sm">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada paket laporan fisik pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($packages->hasPages())
            <div class="card-footer bg-white">{{ $packages->links() }}</div>
        @endif
    </div>
@endsection
