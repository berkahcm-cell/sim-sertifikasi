@extends('layouts.public')

@section('title', 'Skema Sertifikasi')

@section('content')
    <section class="portal-hero py-5">
        <div class="container py-2">
            <h1 class="h2 fw-bold mb-2">Skema Sertifikasi</h1>
            <p class="mb-0 opacity-75">Daftar skema aktif yang telah dipublikasikan dan masih berlaku.</p>
        </div>
    </section>

    <section class="py-4 py-lg-5">
        <div class="container">
            <div class="portal-card p-3 p-lg-4 mb-4">
                <form method="GET" action="{{ route('public.schemes.index') }}" class="row g-2 align-items-end">
                    <div class="col-12 col-lg-6">
                        <label for="search" class="form-label small fw-semibold">Cari nama atau kode skema</label>
                        <input type="search" id="search" name="search" class="form-control" value="{{ $filters['search'] }}" maxlength="120" placeholder="mis. Teknisi Jaringan / KODE-SKEMA">
                    </div>
                    <div class="col-12 col-lg-3">
                        <label for="type" class="form-label small fw-semibold">Kategori</label>
                        <select id="type" name="type" class="form-select">
                            <option value="">Semua kategori</option>
                            @foreach ($types as $value => $label)
                                <option value="{{ $value }}" @selected($filters['type'] === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-lg-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-search me-1"></i> Cari</button>
                        @if ($filters['search'] !== '' || $filters['type'] !== '')
                            <a href="{{ route('public.schemes.index') }}" class="btn btn-outline-secondary" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="small text-muted">Menampilkan {{ $schemes->firstItem() ?? 0 }}&ndash;{{ $schemes->lastItem() ?? 0 }} dari {{ $schemes->total() }} skema</div>
                <a href="{{ route('public.guides.index') }}" class="small link-primary text-decoration-none"><i class="bi bi-question-circle me-1"></i>Panduan memilih skema</a>
            </div>

            <div class="row g-3">
                @forelse ($schemes as $scheme)
                    <div class="col-md-6 col-lg-4">
                        <div class="portal-card h-100 p-4 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <span class="badge text-bg-light font-monospace">{{ $scheme->code }}</span>
                                <span class="badge text-bg-primary">{{ $scheme->competency_units_count ?? 0 }} Unit Kompetensi</span>
                            </div>
                            <h2 class="h6 fw-bold mb-2">
                                <a href="{{ route('public.schemes.show', $scheme->getKey()) }}" class="text-decoration-none text-body stretched-link">{{ $scheme->name }}</a>
                            </h2>
                            <p class="small text-muted flex-grow-1 mb-3">{{ \Illuminate\Support\Str::limit(strip_tags((string) $scheme->description), 140) ?: 'Detail skema tersedia pada halaman informasi skema.' }}</p>
                            <div class="small text-muted d-flex flex-wrap gap-2">
                                @if ($scheme->type)
                                    <span><i class="bi bi-tag me-1"></i>{{ config('sim_serti.scheme_types.'.$scheme->type, ucfirst($scheme->type)) }}</span>
                                @endif
                                @if ($scheme->effective_until)
                                    <span><i class="bi bi-calendar-check me-1"></i>s.d. {{ $scheme->effective_until->format('d-m-Y') }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="alert alert-light border text-center py-5 mb-0">
                            <i class="bi bi-journal-x fs-2 d-block text-muted mb-2"></i>
                            <div class="fw-semibold">Skema tidak ditemukan</div>
                            <div class="small text-muted">Coba ubah kata kunci atau filter kategori.</div>
                        </div>
                    </div>
                @endforelse
            </div>

            <div class="mt-4">
                {{ $schemes->links() }}
            </div>
        </div>
    </section>
@endsection
