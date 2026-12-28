@extends('layouts.public')

@section('title', 'Jadwal Uji Kompetensi')

@section('content')
    <section class="portal-hero py-5">
        <div class="container py-2">
            <h1 class="h2 fw-bold mb-2">Jadwal Uji Kompetensi</h1>
            <p class="mb-0 opacity-75">Kalender dan daftar jadwal asesmen yang dipublikasikan untuk publik.</p>
        </div>
    </section>

    <section class="py-4 py-lg-5">
        <div class="container">
            <div class="portal-card p-3 p-lg-4 mb-4">
                <form method="GET" action="{{ route('public.schedules.index') }}" class="row g-2 align-items-end">
                    <div class="col-12 col-md-6 col-lg-3">
                        <label for="scheme_id" class="form-label small fw-semibold">Skema</label>
                        <select id="scheme_id" name="scheme_id" class="form-select form-select-sm">
                            <option value="">Semua skema</option>
                            @foreach ($schemes as $scheme)
                                <option value="{{ $scheme->id }}" @selected((int) ($filters['scheme_id'] ?? 0) === $scheme->id)>{{ $scheme->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-lg-3">
                        <label for="tuk_id" class="form-label small fw-semibold">TUK</label>
                        <select id="tuk_id" name="tuk_id" class="form-select form-select-sm">
                            <option value="">Semua TUK</option>
                            @foreach ($tuks as $tuk)
                                <option value="{{ $tuk->id }}" @selected((int) ($filters['tuk_id'] ?? 0) === $tuk->id)>{{ $tuk->name }}@if ($tuk->city) &middot; {{ $tuk->city }}@endif</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-4 col-lg-2">
                        <label for="date" class="form-label small fw-semibold">Tanggal</label>
                        <input type="date" id="date" name="date" class="form-control form-control-sm" value="{{ $filters['date'] ?? '' }}">
                    </div>
                    <div class="col-6 col-md-4 col-lg-2">
                        <label for="month" class="form-label small fw-semibold">Bulan</label>
                        <input type="month" id="month" name="month" class="form-control form-control-sm" value="{{ $calendar['month'] }}">
                    </div>
                    <div class="col-12 col-md-4 col-lg-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="bi bi-funnel me-1"></i> Filter</button>
                        <a href="{{ route('public.schedules.index') }}" class="btn btn-outline-secondary btn-sm" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                    </div>
                </form>
            </div>

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="portal-card p-3 p-lg-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="h5 fw-bold mb-0">{{ $calendar['monthLabel'] }}</h2>
                            <div class="d-flex gap-2">
                                <a href="{{ route('public.schedules.index', array_filter([...request()->except(['month', 'page']), 'month' => $calendar['previousMonth']])) }}" class="btn btn-sm btn-outline-secondary" aria-label="Bulan sebelumnya"><i class="bi bi-chevron-left"></i></a>
                                <a href="{{ route('public.schedules.index', [...request()->except(['month', 'page']), 'month' => now('Asia/Jakarta')->format('Y-m')]) }}" class="btn btn-sm btn-outline-secondary">Bulan ini</a>
                                <a href="{{ route('public.schedules.index', array_filter([...request()->except(['month', 'page']), 'month' => $calendar['nextMonth']])) }}" class="btn btn-sm btn-outline-secondary" aria-label="Bulan berikutnya"><i class="bi bi-chevron-right"></i></a>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered mb-0 align-top">
                                <thead>
                                    <tr class="small text-muted text-center">
                                        <th>Sen</th><th>Sel</th><th>Rab</th><th>Kam</th><th>Jum</th><th>Sab</th><th>Min</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($calendar['weeks'] as $week)
                                        <tr>
                                            @foreach ($week as $day)
                                                <td class="portal-calendar-cell {{ $day['inMonth'] ? '' : 'is-outside' }} {{ $day['isToday'] ? 'is-today' : '' }}" style="width:14.28%;">
                                                    <div class="d-flex justify-content-between align-items-center small mb-1">
                                                        <span class="fw-semibold">{{ $day['date']->format('j') }}</span>
                                                        @if ($day['isToday'])<span class="badge text-bg-primary">Hari ini</span>@endif
                                                    </div>
                                                    @foreach ($day['events'] as $event)
                                                        <a href="{{ $event['url'] }}" class="portal-calendar-event" title="{{ $event['title'] }} ({{ $event['start_time'] }}) - {{ $event['status'] }}">
                                                            <i class="bi bi-clock me-1"></i>{{ $event['start_time'] }} {{ \Illuminate\Support\Str::limit($event['title'], 22) }}
                                                        </a>
                                                    @endforeach
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="small text-muted mt-2"><i class="bi bi-info-circle me-1"></i>Total {{ $calendar['totalEvents'] }} jadwal pada periode yang dipilih.</div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="portal-card p-4 h-100">
                        <h2 class="h6 fw-bold mb-2"><i class="bi bi-info-circle me-1 text-primary"></i> Keterangan Status</h2>
                        <ul class="list-unstyled small mb-0 d-grid gap-2">
                            <li><span class="badge text-bg-secondary me-2">Akan dibuka</span> Jadwal telah disetujui tampil, pendaftaran belum dibuka.</li>
                            <li><span class="badge text-bg-success me-2">Pendaftaran dibuka</span> Pendaftaran tersedia sesuai kuota dan batas waktu.</li>
                            <li><span class="badge text-bg-warning me-2">Kuota penuh</span> Kapasitas peserta telah terpenuhi.</li>
                            <li><span class="badge text-bg-dark me-2">Pendaftaran ditutup</span> Batas pendaftaran telah lewat atau jadwal selesai.</li>
                            <li><span class="badge text-bg-primary me-2">Dijadwalkan</span> Peserta telah ditetapkan untuk pelaksanaan uji.</li>
                            <li><span class="badge text-bg-danger me-2">Dibatalkan</span> Jadwal dibatalkan oleh LSP.</li>
                        </ul>
                        <div class="small text-muted mt-3">
                            Jadwal yang belum dipublikasikan secara resmi tidak ditampilkan pada portal ini.
                        </div>
                    </div>
                </div>
            </div>

            <div class="portal-card p-3 p-lg-4 mt-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h2 class="h5 fw-bold mb-0">Daftar Jadwal</h2>
                    <span class="small text-muted">{{ $schedules->total() }} jadwal ditemukan</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="small text-muted">
                            <tr>
                                <th>Tanggal &amp; Waktu</th>
                                <th>Skema</th>
                                <th>TUK</th>
                                <th>Kuota</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($schedules as $schedule)
                                <tr>
                                    <td class="text-nowrap">
                                        <div class="fw-semibold">{{ $schedule['assessment_date'] ? \Illuminate\Support\Carbon::parse($schedule['assessment_date'])->locale('id')->translatedFormat('d M Y') : '-' }}</div>
                                        <div class="small text-muted">{{ $schedule['start_time'] }} - {{ $schedule['end_time'] }}</div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold small">{{ $schedule['scheme_name'] }}</div>
                                        <div class="small text-muted font-monospace">{{ $schedule['scheme_code'] }}</div>
                                    </td>
                                    <td class="small">
                                        {{ $schedule['tuk_name'] ?? '-' }}
                                        @if ($schedule['tuk_city'])<div class="text-muted">{{ $schedule['tuk_city'] }}</div>@endif
                                    </td>
                                    <td class="small text-nowrap">
                                        {{ $schedule['remaining_quota'] }} / {{ $schedule['participant_capacity'] }}
                                        <div class="text-muted">sisa kursi</div>
                                    </td>
                                    <td><span class="badge text-bg-light">{{ $schedule['status'] }}</span></td>
                                    <td class="text-end">
                                        <a href="{{ route('public.schedules.show', $schedule['id']) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">
                                        <i class="bi bi-calendar-x fs-3 d-block mb-2"></i>
                                        Tidak ada jadwal uji yang sesuai dengan filter.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $schedules->links() }}</div>
            </div>
        </div>
    </section>
@endsection
