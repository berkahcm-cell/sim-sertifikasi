@extends('layouts.public')

@section('title', $announcement->title)

@section('content')
    <section class="portal-hero py-5">
        <div class="container py-2">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-2 small">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}" class="link-light text-decoration-none">Beranda</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('public.announcements.index') }}" class="link-light text-decoration-none">Pengumuman</a></li>
                    <li class="breadcrumb-item active text-white-50" aria-current="page">Detail</li>
                </ol>
            </nav>
            <h1 class="h2 fw-bold mb-2">{{ $announcement->title }}</h1>
            <div class="d-flex flex-wrap gap-2 align-items-center small">
                @if ($announcement->is_featured)
                    <span class="badge text-bg-warning">Penting</span>
                @endif
                <span><i class="bi bi-calendar-event me-1"></i>{{ $announcement->published_at?->locale('id')->translatedFormat('l, d F Y H:i') }} WIB</span>
            </div>
        </div>
    </section>

    <section class="py-4 py-lg-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <article class="portal-card p-4 p-lg-5">
                        @if ($announcement->excerpt)
                            <p class="lead fs-6 text-muted border-start border-3 ps-3">{{ $announcement->excerpt }}</p>
                        @endif
                        <div class="portal-guide-content">
                            {!! $announcement->body !!}
                        </div>
                        <hr>
                        <div class="d-flex flex-wrap justify-content-between gap-2 small">
                            <span class="text-muted">Terakhir diperbarui {{ $announcement->updated_at?->format('d-m-Y H:i') }} WIB</span>
                            <a href="{{ route('public.announcements.index') }}" class="text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Semua pengumuman</a>
                        </div>
                    </article>
                </div>
            </div>
        </div>
    </section>
@endsection
