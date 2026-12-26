@extends('layouts.app')

@section('title', 'Rekapitulasi Dokumen')

@section('page-header')
    <x-page-header title="Rekapitulasi Dokumen Administrasi" subtitle="Ringkasan jumlah dokumen internal per jenis dan status sesuai filter serta lingkup akses Anda.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.assessment-admin.dashboard')],
                ['label' => 'Administrasi Asesmen', 'url' => route('admin.assessment-admin.documents.index')],
                ['label' => 'Rekapitulasi Dokumen'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.assessment-admin.documents.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul me-1"></i> Daftar Dokumen</a>
            <a href="{{ route('admin.assessment-admin.print-history.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-clock-history me-1"></i> Riwayat Cetak</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.assessment-admin.documents.recap') }}" class="row g-2 align-items-end">
                @include('certification-administration.partials.schedule-filters', ['filters' => $filters, 'options' => $options, 'showStatus' => false])
                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                    <a href="{{ route('admin.assessment-admin.documents.recap') }}" class="btn btn-outline-secondary" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-lg-7">
            <div class="card sim-card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-collection me-1"></i> Per Jenis Dokumen</div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="table-light"><tr><th>Jenis Dokumen</th><th class="text-end">Jumlah</th><th class="text-end">Persentase</th></tr></thead>
                        <tbody>
                            @forelse ($documentTypes as $value => $label)
                                @php $count = (int) ($byType[$value] ?? 0); @endphp
                                <tr>
                                    <td>{{ $label }}</td>
                                    <td class="text-end">{{ $count }}</td>
                                    <td class="text-end">{{ $total > 0 ? number_format(($count / $total) * 100, 1) : '0.0' }}%</td>
                                </tr>
                            @empty
                            @endforelse
                        </tbody>
                        <tfoot class="table-light"><tr><th>Total</th><th class="text-end">{{ $total }}</th><th class="text-end">100%</th></tr></tfoot>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-5">
            <div class="card sim-card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-diagram-3 me-1"></i> Per Status Dokumen</div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="table-light"><tr><th>Status</th><th class="text-end">Jumlah</th></tr></thead>
                        <tbody>
                            @foreach ($documentStatuses as $value => $label)
                                <tr>
                                    <td>{{ $label }}</td>
                                    <td class="text-end">{{ (int) ($byStatus[$value] ?? 0) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
