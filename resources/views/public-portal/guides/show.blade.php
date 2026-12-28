@extends('layouts.public')

@section('title', $guide->title)

@section('content')
    <section class="portal-hero py-5">
        <div class="container py-2">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-2 small">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}" class="link-light text-decoration-none">Beranda</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('public.guides.index') }}" class="link-light text-decoration-none">Panduan Asesi</a></li>
                    <li class="breadcrumb-item active text-white-50" aria-current="page">{{ $guide->title }}</li>
                </ol>
            </nav>
            <span class="badge text-bg-light mb-2">{{ $guide->category ?: 'Umum' }}</span>
            <h1 class="h2 fw-bold mb-2">{{ $guide->title }}</h1>
            @if ($guide->summary)
                <p class="mb-0 opacity-75">{{ $guide->summary }}</p>
            @endif
        </div>
    </section>

    <section class="py-4 py-lg-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-3 order-lg-2">
                    <div class="portal-card p-4 mb-3 portal-toc">
                        <h2 class="h6 fw-bold mb-2"><i class="bi bi-list-ol me-1 text-primary"></i> Daftar Isi</h2>
                        @if (! empty($toc))
                            <ul class="list-unstyled small mb-0 d-grid gap-1">
                                @foreach ($toc as $item)
                                    <li class="{{ $item['level'] === 3 ? 'ps-3' : '' }}">
                                        <a href="#{{ $item['id'] }}">{{ $item['title'] }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <div class="small text-muted">Panduan ini tidak memiliki subjudul terstruktur.</div>
                        @endif

                        @if ($guide->pdf_path)
                            <hr>
                            <a href="{{ route('public.guides.pdf', $guide->slug) }}" class="btn btn-sm btn-outline-danger w-100">
                                <i class="bi bi-file-earmark-pdf me-1"></i> Unduh PDF
                            </a>
                        @endif
                        @if ($guide->video_url)
                            <div class="mt-2">
                                <a href="{{ $guide->video_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary w-100">
                                    <i class="bi bi-play-btn me-1"></i> Tonton Video
                                </a>
                            </div>
                        @endif
                    </div>

                    <div class="portal-card p-4 mb-3">
                        <h2 class="h6 fw-bold mb-2"><i class="bi bi-search me-1 text-primary"></i> Cari di Panduan</h2>
                        <form method="GET" action="{{ route('public.guides.show', $guide->slug) }}">
                            <label for="guide-search" class="visually-hidden">Kata kunci</label>
                            <input type="search" id="guide-search" name="search" class="form-control form-control-sm mb-2" value="{{ $search }}" maxlength="120" placeholder="Cari kata kunci...">
                            <button class="btn btn-sm btn-primary w-100" type="submit">Cari</button>
                        </form>
                        @if ($search)
                            <div class="small text-muted mt-2">Filter aktif: <strong>{{ $search }}</strong> &middot; <a href="{{ route('public.guides.show', $guide->slug) }}">reset</a></div>
                        @endif
                    </div>

                    <div class="portal-card p-4">
                        <h2 class="h6 fw-bold mb-2"><i class="bi bi-journal-text me-1 text-primary"></i> Bab Lainnya</h2>
                        <div class="d-grid gap-1 small">
                            @foreach ($guides as $item)
                                <a href="{{ route('public.guides.show', $item->slug) }}" class="text-decoration-none py-1 {{ $item->getKey() === $guide->getKey() ? 'fw-bold text-primary' : 'text-body' }}">
                                    {{ $item->title }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="col-lg-9 order-lg-1">
                    <article class="portal-card p-4 p-lg-5">
                        <div class="portal-guide-content">
                            {!! $renderedContent !!}
                        </div>
                    </article>

                    <div class="d-flex flex-wrap justify-content-between gap-2 mt-3">
                        @if ($previous)
                            <a href="{{ route('public.guides.show', $previous->slug) }}" class="btn btn-outline-secondary btn-sm text-start">
                                <span class="d-block small text-muted">Sebelumnya</span>
                                <i class="bi bi-arrow-left me-1"></i>{{ $previous->title }}
                            </a>
                        @else
                            <span></span>
                        @endif
                        @if ($next)
                            <a href="{{ route('public.guides.show', $next->slug) }}" class="btn btn-outline-primary btn-sm text-end">
                                <span class="d-block small text-muted">Berikutnya</span>
                                {{ $next->title }}<i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        @endif
                    </div>

                    <div class="portal-card p-4 mt-4">
                        <h2 class="h6 fw-bold mb-3"><i class="bi bi-question-circle me-1 text-primary"></i> FAQ Terkait</h2>
                        @php
                            $faqList = $faqs->values();
                        @endphp
                        @if ($faqList->isNotEmpty())
                            <div class="accordion accordion-flush" id="guideFaqAccordion">
                                @foreach ($faqList as $faq)
                                    <div class="accordion-item">
                                        <h3 class="accordion-header" id="faqHeading{{ $loop->index }}">
                                            <button class="accordion-button collapsed small fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#faqCollapse{{ $loop->index }}" aria-expanded="false" aria-controls="faqCollapse{{ $loop->index }}">
                                                {{ $faq->question }}
                                            </button>
                                        </h3>
                                        <div id="faqCollapse{{ $loop->index }}" class="accordion-collapse collapse" aria-labelledby="faqHeading{{ $loop->index }}" data-bs-parent="#guideFaqAccordion">
                                            <div class="accordion-body small text-muted">{{ $faq->answer }}</div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="small text-muted">Tidak ada FAQ yang cocok dengan pencarian.</div>
                        @endif
                        <div class="mt-3">
                            <a href="{{ route('public.guides.index') }}" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Kembali ke daftar panduan</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
