@extends('layouts.public')

@section('title', $scheme->name)

@section('content')
    <section class="portal-hero py-5">
        <div class="container py-2">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-2 small">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}" class="link-light text-decoration-none">Beranda</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('public.schemes.index') }}" class="link-light text-decoration-none">Skema Sertifikasi</a></li>
                    <li class="breadcrumb-item active text-white-50" aria-current="page">{{ $scheme->code }}</li>
                </ol>
            </nav>
            <span class="badge text-bg-light font-monospace mb-2">{{ $scheme->code }}</span>
            <h1 class="h2 fw-bold mb-2">{{ $scheme->name }}</h1>
            <p class="mb-0 opacity-75">
                {{ $scheme->type ? config('sim_serti.scheme_types.'.$scheme->type, ucfirst($scheme->type)) : 'Skema Kompetensi' }}
                @if ($scheme->effective_until) &middot; Berlaku s.d. {{ $scheme->effective_until->format('d-m-Y') }} @endif
            </p>
        </div>
    </section>

    <section class="py-4 py-lg-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="portal-card p-4 mb-4">
                        <h2 class="h5 fw-bold mb-3">Deskripsi Skema</h2>
                        <div class="text-muted" style="white-space: pre-line;">{{ $scheme->description ?: 'Deskripsi skema belum tersedia.' }}</div>
                        @if ($scheme->requirements)
                            <hr>
                            <h3 class="h6 fw-bold mb-2">Persyaratan Umum</h3>
                            <div class="text-muted small" style="white-space: pre-line;">{{ $scheme->requirements }}</div>
                        @endif
                    </div>

                    <div class="portal-card p-4 mb-4">
                        <h2 class="h5 fw-bold mb-3">Unit Kompetensi</h2>
                        @forelse ($units as $unit)
                            <div class="border rounded-3 p-3 mb-3">
                                <div class="d-flex flex-wrap justify-content-between gap-2">
                                    <div>
                                        <span class="badge text-bg-light font-monospace me-1">{{ $unit->code }}</span>
                                        <span class="fw-semibold">{{ $unit->title }}</span>
                                    </div>
                                </div>
                                @if ($unit->description)
                                    <p class="small text-muted mb-2 mt-2">{{ $unit->description }}</p>
                                @endif

                                @foreach ($unit->elements as $element)
                                    <div class="border-start border-3 ps-3 mt-3">
                                        <div class="small fw-semibold">
                                            @if ($element->code)<span class="text-muted me-1">{{ $element->code }}</span>@endif
                                            {{ $element->title }}
                                        </div>
                                        @if ($element->description)
                                            <div class="small text-muted mb-1">{{ $element->description }}</div>
                                        @endif
                                        @if ($element->performanceCriteria->isNotEmpty())
                                            <div class="text-muted small fw-semibold mt-2 mb-1">Kriteria Unjuk Kerja (KUK)</div>
                                            <ul class="small mb-0 ps-3">
                                                @foreach ($element->performanceCriteria as $criterion)
                                                    <li class="mb-1">
                                                        @if ($criterion->code)<span class="text-muted font-monospace me-1">{{ $criterion->code }}</span>@endif
                                                        {{ $criterion->description }}
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @empty
                            <div class="alert alert-light border mb-0 small">Belum ada unit kompetensi aktif untuk skema ini.</div>
                        @endforelse
                    </div>

                    <div class="portal-card p-4">
                        <h2 class="h5 fw-bold mb-3">Jadwal Uji untuk Skema Ini</h2>
                        <div class="d-grid gap-2">
                            @forelse ($publicSchedules as $schedule)
                                <a href="{{ route('public.schedules.show', $schedule['id']) }}" class="border rounded-3 p-3 text-decoration-none text-body d-flex flex-wrap justify-content-between gap-2">
                                    <div>
                                        <div class="fw-semibold">{{ $schedule['title'] ?: $schedule['scheme_name'] }}</div>
                                        <div class="small text-muted"><i class="bi bi-geo-alt me-1"></i>{{ $schedule['tuk_name'] ?? 'Lokasi belum ditentukan' }} @if ($schedule['tuk_city']) &middot; {{ $schedule['tuk_city'] }} @endif</div>
                                    </div>
                                    <div class="text-end small">
                                        <div class="fw-semibold">{{ $schedule['assessment_date'] ? \Illuminate\Support\Carbon::parse($schedule['assessment_date'])->format('d-m-Y') : '-' }}</div>
                                        <div class="text-muted">{{ $schedule['start_time'] }} - {{ $schedule['end_time'] }}</div>
                                        <span class="badge text-bg-light mt-1">{{ $schedule['status'] }}</span>
                                    </div>
                                </a>
                            @empty
                                <div class="alert alert-light border mb-0 small">Belum ada jadwal uji publik untuk skema ini.</div>
                            @endforelse
                        </div>
                        <div class="mt-3">
                            <a href="{{ route('public.schedules.index', ['scheme_id' => $scheme->getKey()]) }}" class="btn btn-sm btn-outline-primary">Lihat semua jadwal skema ini</a>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="portal-card p-4 mb-4">
                        <h2 class="h6 fw-bold mb-3"><i class="bi bi-file-earmark-text me-1 text-primary"></i> Dokumen Persyaratan</h2>
                        @forelse ($requirements as $requirement)
                            <div class="d-flex justify-content-between align-items-start gap-2 border-bottom pb-2 mb-2">
                                <div>
                                    <div class="small fw-semibold">{{ $requirement->name }}</div>
                                    @if ($requirement->description)
                                        <div class="small text-muted">{{ $requirement->description }}</div>
                                    @endif
                                </div>
                                @if ($requirement->is_required)
                                    <span class="badge text-bg-danger">Wajib</span>
                                @else
                                    <span class="badge text-bg-light">Opsional</span>
                                @endif
                            </div>
                        @empty
                            <div class="small text-muted">Daftar dokumen persyaratan akan diinformasikan pada formulir pendaftaran APL-01.</div>
                        @endforelse
                    </div>

                    <div class="portal-card p-4 mb-4">
                        <h2 class="h6 fw-bold mb-3"><i class="bi bi-cash-coin me-1 text-primary"></i> Biaya Sertifikasi Publik</h2>
                        @forelse ($fees as $fee)
                            <div class="border-bottom pb-2 mb-2">
                                <div class="d-flex justify-content-between gap-2">
                                    <span class="small fw-semibold">{{ $fee->fee_name }}</span>
                                    <span class="small fw-bold text-primary text-nowrap">{{ $fee->currency ?: 'IDR' }} {{ number_format((float) $fee->amount, 0, ',', '.') }}</span>
                                </div>
                                @if ($fee->fee_description)
                                    <div class="small text-muted">{{ $fee->fee_description }}</div>
                                @endif
                                <div class="small text-muted">
                                    Berlaku {{ $fee->effective_from?->format('d-m-Y') ?? '-' }} s.d. {{ $fee->effective_until?->format('d-m-Y') ?? 'selesai' }}
                                </div>
                            </div>
                        @empty
                            <div class="small text-muted">Belum ada informasi biaya publik untuk skema ini. Hubungi LSP untuk rincian biaya.</div>
                        @endforelse
                    </div>

                    <div class="portal-card p-4 mb-4">
                        <h2 class="h6 fw-bold mb-3"><i class="bi bi-geo-alt me-1 text-primary"></i> Mitra &amp; TUK Terkait</h2>
                        <div class="small fw-semibold mb-1">Tempat Uji Kompetensi (TUK)</div>
                        @forelse ($tuks as $tuk)
                            <div class="small text-muted mb-1">
                                <i class="bi bi-check2-circle me-1 text-success"></i>{{ $tuk['name'] }}
                                @if (! empty($tuk['city'])) &middot; {{ $tuk['city'] }} @endif
                                @if (! empty($tuk['province'])) &middot; {{ $tuk['province'] }} @endif
                            </div>
                        @empty
                            <div class="small text-muted mb-2">Belum ada TUK yang tercantum pada jadwal publik.</div>
                        @endforelse
                        @if ($mitras->isNotEmpty())
                            <div class="small fw-semibold mb-1 mt-3">Mitra</div>
                            @foreach ($mitras as $mitra)
                                <div class="small text-muted mb-1"><i class="bi bi-check2-circle me-1 text-success"></i>{{ $mitra['name'] }}</div>
                            @endforeach
                        @endif
                    </div>

                    <div class="portal-card p-4">
                        <h2 class="h6 fw-bold mb-2">Pendaftaran Sertifikasi</h2>
                        <p class="small text-muted">
                            Pendaftaran sertifikasi dilakukan melalui aplikasi resmi setelah Anda memiliki akun Asesi.
                            Pastikan data profil dan dokumen persyaratan telah lengkap.
                        </p>
                        @if ($registrationEnabled)
                            <div class="d-grid gap-2">
                                <a href="{{ route('register.asesi.form') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i> Daftar Akun Asesi</a>
                                <a href="{{ route('login') }}" class="btn btn-outline-primary"><i class="bi bi-box-arrow-in-right me-1"></i> Login &amp; Daftar Sertifikasi</a>
                            </div>
                        @else
                            <div class="alert alert-warning small mb-0">Pendaftaran sertifikasi melalui portal sedang dinonaktifkan. Silakan hubungi LSP.</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
