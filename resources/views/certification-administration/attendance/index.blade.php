@extends('layouts.app')

@section('title', $assessor ? 'Daftar Hadir Asesor' : 'Daftar Hadir Asesi')

@section('page-header')
    <x-page-header :title="$assessor ? 'Daftar Hadir Asesor' : 'Daftar Hadir Asesi'" :subtitle="$assessor ? 'Daftar hadir asesor hanya memuat penugasan valid (diterima/dikonfirmasi/selesai) pada jadwal dalam lingkup Anda.' : 'Daftar hadir asesi memuat status Hadir, Tidak Hadir, Terlambat, Izin, dan Belum Dikonfirmasi dari data kehadiran nyata.'">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.assessment-admin.dashboard')],
                ['label' => $assessor ? 'Daftar Hadir Asesor' : 'Daftar Hadir Asesi'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route($assessor ? 'admin.assessment-admin.attendance.assessor.index' : 'admin.assessment-admin.attendance.applicant.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-repeat me-1"></i> Muat Ulang</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route($assessor ? 'admin.assessment-admin.attendance.assessor.index' : 'admin.assessment-admin.attendance.applicant.index') }}" class="row g-2 align-items-end">
                @include('certification-administration.partials.schedule-filters', ['filters' => $filters, 'options' => $options, 'showStatus' => true])
                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                    <a href="{{ route($assessor ? 'admin.assessment-admin.attendance.assessor.index' : 'admin.assessment-admin.attendance.applicant.index') }}" class="btn btn-outline-secondary" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    @php
        $routePrefix = $assessor ? 'admin.assessment-admin.attendance.assessor.' : 'admin.assessment-admin.attendance.applicant.';
        $viewPermission = $assessor ? 'assessment-admin.attendance.assessor.view' : 'assessment-admin.attendance.applicant.view';
        $printPermission = $assessor ? 'assessment-admin.attendance.assessor.print' : 'assessment-admin.attendance.applicant.print';
        $canPrint = auth()->user()?->can($printPermission) ?? false;
    @endphp
    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-calendar3 me-1"></i> Jadwal Asesmen</span>
            <span class="badge text-bg-light border">Total {{ $schedules->total() }} jadwal</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nomor Jadwal</th>
                        <th>Judul</th>
                        <th>Tanggal &amp; Waktu</th>
                        <th>Skema</th>
                        <th>TUK</th>
                        <th>Mitra</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($schedules as $schedule)
                        <tr>
                            <td class="small fw-semibold">{{ $schedule->schedule_number ?: '#'.$schedule->id }}</td>
                            <td class="small">{{ $schedule->title ?: $schedule->displayTitle() }}</td>
                            <td class="small">
                                <div>{{ $schedule->assessment_date?->format('d-m-Y') ?? '-' }}</div>
                                <div class="text-muted">{{ $schedule->start_time ?: '-' }} s.d. {{ $schedule->end_time ?: '-' }}</div>
                            </td>
                            <td class="small">{{ $schedule->scheme?->name ?? $schedule->scheme_name_snapshot ?? '-' }}</td>
                            <td class="small">{{ $schedule->tuk?->name ?? $schedule->tuk_name_snapshot ?? '-' }}</td>
                            <td class="small">{{ $schedule->mitra?->name ?? '-' }}</td>
                            <td class="small">
                                @if ($schedule->status)
                                    <span class="badge text-bg-{{ $schedule->status->badgeClass() }}">{{ $schedule->status->label() }}</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="small">
                                <div class="d-flex flex-wrap gap-1">
                                    @if (auth()->user()?->can($viewPermission))
                                        <a href="{{ route($routePrefix.'show', $schedule->id) }}" class="btn btn-outline-primary btn-sm">Lihat</a>
                                    @endif
                                    @if ($canPrint)
                                        <a href="{{ route($routePrefix.'print', $schedule->id) }}" class="btn btn-outline-secondary btn-sm">Cetak</a>
                                        <a href="{{ route($routePrefix.'pdf', $schedule->id) }}" class="btn btn-outline-danger btn-sm">PDF</a>
                            <a href="{{ route($routePrefix.'docx', $schedule->id) }}" class="btn btn-outline-primary btn-sm">DOCX</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Belum ada jadwal dalam lingkup dan filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($schedules->hasPages())
            <div class="card-footer bg-white">{{ $schedules->links() }}</div>
        @endif
    </div>
@endsection
