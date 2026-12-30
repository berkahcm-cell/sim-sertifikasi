@extends('layouts.app')

@section('title', 'Checklist Kelengkapan Laporan')

@section('page-header')
    <x-page-header title="Checklist Kelengkapan Laporan" subtitle="Butir pemeriksaan sebelum, saat, dan setelah kegiatan. Kewajiban butir dapat dikonfigurasi per tipe kegiatan atau skema dan tidak otomatis wajib untuk semua kegiatan.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.physical-admin.dashboard')],
                ['label' => 'Checklist Kelengkapan Laporan'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.physical-admin.checklists.index') }}" class="row g-2 align-items-end">
                @include('physical-certification-administration.partials.filters', ['filters' => $filters, 'options' => $options, 'showStatus' => false])
                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                    <a href="{{ route('admin.physical-admin.checklists.index') }}" class="btn btn-outline-secondary" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-list-check me-1"></i> Checklist Tersedia</span>
            <span class="badge text-bg-light border">Total {{ $checklists->total() }}</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light"><tr><th>Judul</th><th>Kegiatan / TUK</th><th>Skema</th><th>Status</th><th>Kelengkapan</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse ($checklists as $checklist)
                        @php $required = $checklist->items->where('is_required', true); $done = $required->where('is_completed', true)->count(); @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $checklist->title }}</div>
                                <div class="small text-muted">{{ $checklist->checklist_type }} &middot; {{ $checklist->creator?->name ?? '-' }}</div>
                            </td>
                            <td class="small">{{ $checklist->schedule?->schedule_number ?? '-' }} &middot; {{ $checklist->schedule?->tuk?->name ?? '-' }}</td>
                            <td class="small">{{ $checklist->scheme?->name ?? '-' }}</td>
                            <td>
                                <span class="badge text-bg-{{ $checklist->status === 'final' ? 'success' : 'secondary' }}">{{ ucfirst($checklist->status) }}</span>
                            </td>
                            <td class="small">{{ $done }} / {{ $required->count() }} butir wajib</td>
                            <td><a href="{{ route('admin.physical-admin.checklists.show', $checklist->id) }}" class="btn btn-outline-primary btn-sm">Kelola</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada checklist pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($checklists->hasPages())
            <div class="card-footer bg-white">{{ $checklists->links() }}</div>
        @endif
    </div>

    @if (auth()->user()?->can('physical-admin.checklists.manage'))
        <div class="card sim-card">
            <div class="card-header fw-semibold"><i class="bi bi-plus-circle me-1"></i> Buat Checklist untuk Kegiatan</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th>Kegiatan</th><th>Tanggal</th><th>Skema / TUK</th><th>Status Kegiatan</th><th>Checklist</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @forelse ($activities as $activity)
                            @php $existing = $existingBySchedule->get($activity->id); @endphp
                            <tr>
                                <td>{{ $activity->schedule_number ?: '#'.$activity->id }} &middot; {{ $activity->title ?: $activity->scheme?->name }}</td>
                                <td class="small">{{ $activity->assessment_date?->format('d-m-Y') ?? '-' }}</td>
                                <td class="small">{{ $activity->scheme?->name ?? '-' }} &middot; {{ $activity->tuk?->name ?? '-' }}</td>
                                <td class="small">{{ $activity->status?->label() ?? '-' }}</td>
                                <td>{{ $existing ? 'Sudah ada' : 'Belum ada' }}</td>
                                <td>
                                    @if ($existing)
                                        <a href="{{ route('admin.physical-admin.checklists.show', $existing->id) }}" class="btn btn-outline-primary btn-sm">Kelola</a>
                                    @else
                                        <form method="POST" action="{{ route('admin.physical-admin.checklists.ensure', $activity->id) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="bi bi-plus-lg me-1"></i> Buat Checklist</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada kegiatan pada filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
