@extends('layouts.app')

@section('title', $title)

@section('page-header')
    <x-page-header :title="$group['label']" :subtitle="$group['description']">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => $group['label']],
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
        <div class="card-body d-flex flex-wrap align-items-center gap-3">
            <span class="sim-module-group-icon bg-{{ $group['variant'] }}-subtle text-{{ $group['variant'] }} flex-shrink-0" aria-hidden="true">
                <i class="bi {{ $group['icon'] }}"></i>
            </span>
            <div class="min-w-0 flex-grow-1">
                <div class="fw-bold fs-5">{{ $group['label'] }}</div>
                <div class="text-muted small">{{ $group['description'] }}</div>
            </div>
            <span class="badge rounded-pill sim-badge-soft">{{ $group['submodule_count'] }} submodul aktif</span>
        </div>
    </div>

    <div class="row g-3">
        @foreach ($group['items'] as $item)
            <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                <x-module-card :item="$item" />
            </div>
        @endforeach
    </div>
@endsection
