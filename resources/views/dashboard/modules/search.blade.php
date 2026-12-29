@extends('layouts.app')

@section('title', $title)

@section('page-header')
    <x-page-header title="Cari Modul" subtitle="Temukan modul berdasarkan nama modul atau kategori kelompok modul.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Cari Modul'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke Dashboard
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mb-3">
        <div class="card-body">
            <x-module-search :action="route('dashboard.modules.search')" :term="$term" />
        </div>
    </div>

    @if ($term === '')
        <div class="card sim-card mb-3">
            <div class="card-body">
                <x-dashboard.empty-state icon="bi-search" message="Masukkan kata kunci nama modul atau kategori untuk mulai mencari." />
            </div>
        </div>
        <div class="row g-3">
            @foreach ($allGroups as $group)
                <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                    <x-module-group-card :group="$group" />
                </div>
            @endforeach
        </div>
    @elseif ($groups === [])
        <div class="card sim-card">
            <div class="card-body">
                <x-dashboard.empty-state icon="bi-search" :message="'Tidak ada modul yang cocok dengan kata kunci “'.$term.'” atau Anda tidak memiliki akses ke modul tersebut.'" />
            </div>
        </div>
    @else
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div class="fw-semibold">Hasil pencarian untuk &ldquo;{{ $term }}&rdquo;</div>
            <span class="badge rounded-pill sim-badge-soft">{{ collect($groups)->sum('submodule_count') }} modul ditemukan</span>
        </div>
        @foreach ($groups as $group)
            <section class="mb-4" aria-labelledby="search-group-{{ $group['slug'] }}">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <h2 class="h6 fw-bold mb-0" id="search-group-{{ $group['slug'] }}">
                        <i class="bi {{ $group['icon'] }} text-sim-primary me-1" aria-hidden="true"></i>{{ $group['label'] }}
                    </h2>
                    @if ($group['url'])
                        <a href="{{ $group['url'] }}" class="small fw-semibold text-decoration-none">Lihat semua submodul</a>
                    @endif
                </div>
                <div class="row g-3">
                    @foreach ($group['items'] as $item)
                        <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                            <x-module-card :item="$item" />
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    @endif
@endsection
