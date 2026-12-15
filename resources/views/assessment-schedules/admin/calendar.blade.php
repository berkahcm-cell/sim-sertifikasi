@extends('layouts.app')

@section('title', 'Kalender Asesmen')

@push('head')
    @vite('resources/js/schedule-calendar.js')
@endpush

@section('page-header')
    <x-page-header title="Kalender Asesmen" subtitle="Pantau sebaran jadwal asesmen berdasarkan tanggal, skema, Mitra, TUK, dan status.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Jadwal Asesmen', 'url' => route('assessment-schedules.index')],
                ['label' => 'Kalender'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('assessment-schedules.index') }}" class="btn btn-outline-secondary"><i class="bi bi-list-ul me-1"></i> Daftar Jadwal</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mb-3">
        <div class="card-body">
            <form id="calendar-filters" class="row g-2 align-items-end">
                <div class="col-6 col-lg-2">
                    <label for="cal-status" class="form-label small fw-semibold">Status</label>
                    <select class="form-select form-select-sm" id="cal-status" name="status">
                        <option value="">Semua status</option>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-3">
                    <label for="cal-scheme" class="form-label small fw-semibold">Skema</label>
                    <select class="form-select form-select-sm" id="cal-scheme" name="scheme_id">
                        <option value="">Semua skema</option>
                        @foreach ($schemes as $scheme)
                            <option value="{{ $scheme->id }}">{{ $scheme->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-3">
                    <label for="cal-mitra" class="form-label small fw-semibold">Mitra</label>
                    <select class="form-select form-select-sm" id="cal-mitra" name="mitra_id">
                        <option value="">Semua mitra</option>
                        @foreach ($mitras as $mitra)
                            <option value="{{ $mitra->id }}">{{ $mitra->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-3">
                    <label for="cal-tuk" class="form-label small fw-semibold">TUK</label>
                    <select class="form-select form-select-sm" id="cal-tuk" name="tuk_id">
                        <option value="">Semua TUK</option>
                        @foreach ($tuks as $tuk)
                            <option value="{{ $tuk->id }}">{{ $tuk->name }}</option>
                        @endforeach
                    </select>
                </div>
            </form>

            <div class="d-flex flex-wrap gap-3 mt-3 small">
                <span><span class="badge" style="background:#6c757d;">&nbsp;</span> Draf</span>
                <span><span class="badge" style="background:#0dcaf0;">&nbsp;</span> Dibuka</span>
                <span><span class="badge" style="background:#ffc107;">&nbsp;</span> Penuh</span>
                <span><span class="badge" style="background:#0d6efd;">&nbsp;</span> Terkonfirmasi / Berlangsung</span>
                <span><span class="badge" style="background:#198754;">&nbsp;</span> Selesai</span>
                <span><span class="badge" style="background:#fd7e14;">&nbsp;</span> Dijadwalkan Ulang</span>
                <span><span class="badge" style="background:#dc3545;">&nbsp;</span> Dibatalkan</span>
            </div>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-body">
            <div id="schedule-calendar" data-events-url="{{ route('assessment-schedules.calendar.events') }}"></div>
            <noscript>
                <div class="alert alert-warning mb-0">Kalender memerlukan JavaScript. Gunakan halaman daftar jadwal sebagai alternatif.</div>
            </noscript>
        </div>
    </div>
@endsection
