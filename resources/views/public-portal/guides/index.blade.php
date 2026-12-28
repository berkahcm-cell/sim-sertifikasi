@extends('layouts.public')

@section('title', 'Panduan Asesi')

@section('content')
    <section class="portal-hero py-5">
        <div class="container py-2">
            <h1 class="h2 fw-bold mb-2">Panduan Asesi</h1>
            <p class="mb-0 opacity-75">Panduan langkah demi langkah menggunakan layanan sertifikasi kompetensi sesuai fitur aplikasi.</p>
        </div>
    </section>

    <section class="py-4 py-lg-5">
        <div class="container">
            <div class="portal-card p-3 p-lg-4 mb-4">
                <form method="GET" action="{{ route('public.guides.index') }}" class="row g-2 align-items-end">
                    <div class="col-12 col-lg-6">
                        <label for="search" class="form-label small fw-semibold">Cari panduan</label>
                        <input type="search" id="search" name="search" class="form-control" value="{{ $filters['search'] }}" maxlength="120" placeholder="mis. APL-01, jadwal, sertifikat">
                    </div>
                    <div class="col-12 col-lg-3">
                        <label for="category" class="form-label small fw-semibold">Kategori</label>
                        <select id="category" name="category" class="form-select">
                            <option value="">Semua kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category }}" @selected($filters['category'] === $category)>{{ $category }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-lg-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-search me-1"></i> Cari</button>
                        @if ($filters['search'] !== '' || $filters['category'] !== '')
                            <a href="{{ route('public.guides.index') }}" class="btn btn-outline-secondary" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="row g-4">
                <div class="col-lg-7">
                    <h2 class="h5 fw-bold mb-3">Daftar Panduan <span class="small fw-normal text-muted">({{ $guides->count() }})</span></h2>
                    <div class="d-grid gap-3">
                        @forelse ($guides as $guide)
                            <article class="portal-card p-4">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                    <span class="badge text-bg-light">{{ $guide->category ?: 'Umum' }}</span>
                                    @if ($guide->pdf_path)
                                        <span class="badge text-bg-danger"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</span>
                                    @endif
                                    @if ($guide->video_url)
                                        <span class="badge text-bg-info"><i class="bi bi-play-btn me-1"></i>Video</span>
                                    @endif
                                </div>
                                <h3 class="h6 fw-bold mb-1">
                                    <a href="{{ route('public.guides.show', $guide->slug) }}" class="text-decoration-none text-body">{{ $guide->title }}</a>
                                </h3>
                                @if ($guide->summary)
                                    <p class="small text-muted mb-2">{{ $guide->summary }}</p>
                                @endif
                                <a href="{{ route('public.guides.show', $guide->slug) }}" class="small fw-semibold text-decoration-none">Baca panduan <i class="bi bi-arrow-right ms-1"></i></a>
                            </article>
                        @empty
                            <div class="alert alert-light border text-center py-5 mb-0">
                                <i class="bi bi-book fs-2 d-block text-muted mb-2"></i>
                                <div class="fw-semibold">Panduan tidak ditemukan</div>
                                <div class="small text-muted">Coba ubah kata kunci atau filter kategori.</div>
                            </div>
                        @endforelse
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="portal-card p-4">
                        <h2 class="h5 fw-bold mb-3"><i class="bi bi-question-circle me-1 text-primary"></i> Pertanyaan yang Sering Diajukan</h2>
                        @forelse ($faqs as $faq)
                            <div class="border-bottom pb-3 mb-3">
                                <div class="fw-semibold small mb-1">{{ $faq->question }}</div>
                                <div class="small text-muted">{{ $faq->answer }}</div>
                                @if ($faq->category)
                                    <span class="badge text-bg-light mt-2">{{ $faq->category }}</span>
                                @endif
                            </div>
                        @empty
                            <div class="small text-muted">Belum ada FAQ yang dipublikasikan.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
