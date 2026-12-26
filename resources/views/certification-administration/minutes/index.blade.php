@extends('layouts.app')

@section('title', 'Berita Acara Asesmen')

@section('page-header')
    <x-page-header title="Berita Acara Asesmen" subtitle="Draf disusun dari data jadwal, peserta, kehadiran, dan penugasan asesor nyata. Review, finalisasi bernomor, revisi beralasan, dan arsip tercatat pada riwayat.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.assessment-admin.dashboard')],
                ['label' => 'Berita Acara Asesmen'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @if (auth()->user()?->can('assessment-admin.minutes.create'))
                <a href="{{ route('admin.assessment-admin.minutes.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> Buat Berita Acara</a>
            @endif
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.assessment-admin.minutes.index') }}" class="row g-2 align-items-end">
                @include('certification-administration.partials.schedule-filters', ['filters' => $filters, 'options' => $options, 'showStatus' => true])
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold" for="minute-status">Status Berita Acara</label>
                    <select id="minute-status" name="minute_status" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($statusOptions as $value => $label)
                            <option value="{{ $value }}" @selected(($extra['minute_status'] ?? null) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                    <a href="{{ route('admin.assessment-admin.minutes.index') }}" class="btn btn-outline-secondary" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    @php $canPrint = auth()->user()?->can('assessment-admin.minutes.print') ?? false; @endphp
    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-file-earmark-medical me-1"></i> Daftar Berita Acara</span>
            <span class="badge text-bg-light border">Total {{ $minutes->total() }} berita acara</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Judul / Jadwal</th>
                        <th>Nomor</th>
                        <th>Versi</th>
                        <th>Status</th>
                        <th>Kehadiran</th>
                        <th>Penyusun / Finalisasi</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($minutes as $minute)
                        <tr>
                            <td class="small">
                                <div class="fw-semibold">{{ $minute->title }}</div>
                                <div class="text-muted">{{ $minute->schedule?->schedule_number ?? '-' }} &middot; {{ $minute->meeting_date?->format('d-m-Y') ?? '-' }} &middot; {{ $minute->schedule?->tuk?->name ?? $minute->tuk_name_snapshot ?? '-' }}</div>
                            </td>
                            <td class="small">{{ $minute->minutes_number ?: 'DRAFT - belum bernomor' }}</td>
                            <td class="small">
                                {{ $minute->version }}
                                @if ($minute->revision_of_id)
                                    <div><span class="badge text-bg-warning">Revisi</span></div>
                                @endif
                                @if ($minute->is_current)
                                    <div><span class="badge text-bg-success">Berlaku</span></div>
                                @endif
                            </td>
                            <td class="small">
                                <span class="badge text-bg-{{ $minute->status->badgeClass() }}">{{ $minute->status->label() }}</span>
                                @if ($minute->archived_at)
                                    <div class="mt-1"><span class="badge text-bg-dark">Diarsipkan</span></div>
                                @endif
                            </td>
                            <td class="small">Hadir {{ $minute->present_count }} / Terdaftar {{ $minute->registered_count }}<br><span class="text-muted">Tidak hadir {{ $minute->absent_count }}, terlambat {{ $minute->late_count }}, izin {{ $minute->excused_count }}</span></td>
                            <td class="small">
                                <div>Disusun: {{ $minute->preparer?->name ?? '-' }}</div>
                                <div class="text-muted">Final: {{ $minute->finalizer?->name ?? '-' }}</div>
                            </td>
                            <td class="small">
                                <div class="d-flex flex-wrap gap-1">
                                    <a href="{{ route('admin.assessment-admin.minutes.show', $minute->id) }}" class="btn btn-outline-primary btn-sm">Detail</a>
                                    <a href="{{ route('admin.assessment-admin.minutes.preview', $minute->id) }}" class="btn btn-outline-secondary btn-sm">Pratinjau</a>
                                    @if ($canPrint)
                                        <a href="{{ route('admin.assessment-admin.minutes.print', $minute->id) }}" class="btn btn-outline-secondary btn-sm">Cetak</a>
                                        <a href="{{ route('admin.assessment-admin.minutes.pdf', $minute->id) }}" class="btn btn-outline-danger btn-sm">PDF</a>
<a href="{{ route('admin.assessment-admin.minutes.docx', $minute->id) }}" class="btn btn-outline-primary btn-sm">DOCX</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada berita acara asesmen dalam lingkup dan filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($minutes->hasPages())
            <div class="card-footer bg-white">{{ $minutes->links() }}</div>
        @endif
    </div>
@endsection
