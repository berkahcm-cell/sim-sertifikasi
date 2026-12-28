@extends('layouts.public')

@section('title', 'Pengumuman')

@section('content')
    <section class="portal-hero py-5">
        <div class="container py-2">
            <h1 class="h2 fw-bold mb-2">Pengumuman</h1>
            <p class="mb-0 opacity-75">Informasi resmi terbaru dari LSP KOMSINDO.</p>
        </div>
    </section>

    <section class="py-4 py-lg-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <div class="d-grid gap-3">
                        @forelse ($announcements as $announcement)
                            <article class="portal-card p-4">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                    @if ($announcement->is_featured)
                                        <span class="badge text-bg-warning">Penting</span>
                                    @endif
                                    <span class="small text-muted"><i class="bi bi-calendar-event me-1"></i>{{ $announcement->published_at?->locale('id')->translatedFormat('d F Y H:i') }}</span>
                                </div>
                                <h2 class="h5 fw-bold mb-2">
                                    <a href="{{ route('public.announcements.show', $announcement->slug) }}" class="text-decoration-none text-body">{{ $announcement->title }}</a>
                                </h2>
                                @if ($announcement->excerpt)
                                    <p class="small text-muted mb-2">{{ $announcement->excerpt }}</p>
                                @endif
                                <a href="{{ route('public.announcements.show', $announcement->slug) }}" class="small fw-semibold text-decoration-none">Baca selengkapnya <i class="bi bi-arrow-right ms-1"></i></a>
                            </article>
                        @empty
                            <div class="alert alert-light border text-center py-5 mb-0">
                                <i class="bi bi-megaphone fs-2 d-block text-muted mb-2"></i>
                                <div class="fw-semibold">Belum ada pengumuman</div>
                                <div class="small text-muted">Pengumuman yang dipublikasikan akan tampil di halaman ini.</div>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
