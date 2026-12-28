@extends('layouts.app')

@php
    $editing = $banner->exists;
    $statusOptions = \App\Modules\PublicPortal\Enums\PublicationStatus::options();
@endphp

@section('title', $editing ? 'Edit Banner' : 'Tambah Banner')

@section('page-header')
    <x-page-header :title="$editing ? 'Edit Banner' : 'Tambah Banner'">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Portal Publik', 'url' => route('admin.public-portal.dashboard')],
                ['label' => 'Banner', 'url' => route('admin.public-portal.banners.index')],
                ['label' => $editing ? 'Edit' : 'Tambah'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <x-flash />
    <form method="POST" action="{{ $editing ? route('admin.public-portal.banners.update', $banner) : route('admin.public-portal.banners.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="card sim-card">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="title" class="form-label fw-semibold">Judul <span class="text-danger">*</span></label>
                        <input type="text" id="title" name="title" class="form-control" maxlength="200" required value="{{ old('title', $banner->title) }}">
                    </div>
                    <div class="col-md-4">
                        <label for="sort_order" class="form-label fw-semibold">Urutan</label>
                        <input type="number" id="sort_order" name="sort_order" class="form-control" min="0" max="9999" value="{{ old('sort_order', $banner->sort_order ?? 0) }}">
                    </div>
                    <div class="col-md-6">
                        <label for="subtitle" class="form-label fw-semibold">Subjudul</label>
                        <input type="text" id="subtitle" name="subtitle" class="form-control" maxlength="255" value="{{ old('subtitle', $banner->subtitle) }}">
                    </div>
                    <div class="col-md-6">
                        <label for="image_path" class="form-label fw-semibold">URL Gambar</label>
                        <input type="text" id="image_path" name="image_path" class="form-control" maxlength="500" value="{{ old('image_path', $banner->image_path) }}" placeholder="https://... atau /storage/...">
                    </div>
                    <div class="col-12">
                        <label for="description" class="form-label fw-semibold">Deskripsi</label>
                        <textarea id="description" name="description" class="form-control" rows="3" maxlength="2000">{{ old('description', $banner->description) }}</textarea>
                    </div>
                    <div class="col-md-4">
                        <label for="cta_label" class="form-label fw-semibold">Label Tombol</label>
                        <input type="text" id="cta_label" name="cta_label" class="form-control" maxlength="100" value="{{ old('cta_label', $banner->cta_label) }}">
                    </div>
                    <div class="col-md-4">
                        <label for="cta_url" class="form-label fw-semibold">Tautan Tombol</label>
                        <input type="text" id="cta_url" name="cta_url" class="form-control" maxlength="500" value="{{ old('cta_url', $banner->cta_url) }}" placeholder="/skema-sertifikasi atau https://...">
                    </div>
                    <div class="col-md-4">
                        <label for="background_color" class="form-label fw-semibold">Warna Latar (CSS)</label>
                        <input type="text" id="background_color" name="background_color" class="form-control" maxlength="255" value="{{ old('background_color', $banner->background_color) }}" placeholder="linear-gradient(135deg,#1e3a8a,#2563eb)">
                    </div>
                    <div class="col-md-4">
                        <label for="starts_at" class="form-label fw-semibold">Mulai Tayang</label>
                        <input type="datetime-local" id="starts_at" name="starts_at" class="form-control" value="{{ old('starts_at', $banner->starts_at?->format('Y-m-d\TH:i')) }}">
                    </div>
                    <div class="col-md-4">
                        <label for="ends_at" class="form-label fw-semibold">Selesai Tayang</label>
                        <input type="datetime-local" id="ends_at" name="ends_at" class="form-control" value="{{ old('ends_at', $banner->ends_at?->format('Y-m-d\TH:i')) }}">
                    </div>
                    <div class="col-md-4">
                        <label for="published_at" class="form-label fw-semibold">Jadwal Publikasi</label>
                        <input type="datetime-local" id="published_at" name="published_at" class="form-control" value="{{ old('published_at', $banner->published_at?->format('Y-m-d\TH:i')) }}">
                    </div>
                    <div class="col-md-4">
                        <label for="status" class="form-label fw-semibold">Status Publikasi <span class="text-danger">*</span></label>
                        <select id="status" name="status" class="form-select" required>
                            @foreach ($statusOptions as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', $banner->status ?? 'draft') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white d-flex gap-2 justify-content-end">
                <a href="{{ route('admin.public-portal.banners.index') }}" class="btn btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan</button>
            </div>
        </div>
    </form>
@endsection
