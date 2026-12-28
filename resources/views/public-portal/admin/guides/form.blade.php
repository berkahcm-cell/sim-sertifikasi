@extends('layouts.app')

@php
    $editing = $guide->exists;
    $statusOptions = \App\Modules\PublicPortal\Enums\PublicationStatus::options();
@endphp

@section('title', $editing ? 'Edit Panduan Asesi' : 'Tambah Panduan Asesi')

@section('page-header')
    <x-page-header :title="$editing ? 'Edit Panduan Asesi' : 'Tambah Panduan Asesi'" subtitle="Konten disanitasi otomatis; hanya HTML aman yang ditampilkan di portal publik.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Portal Publik', 'url' => route('admin.public-portal.dashboard')],
                ['label' => 'Panduan Asesi', 'url' => route('admin.public-portal.guides.index')],
                ['label' => $editing ? 'Edit' : 'Tambah'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <x-flash />
    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.public-portal.guides.update', $guide) : route('admin.public-portal.guides.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="card sim-card">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="title" class="form-label fw-semibold">Judul <span class="text-danger">*</span></label>
                        <input type="text" id="title" name="title" class="form-control" maxlength="200" required value="{{ old('title', $guide->title) }}">
                    </div>
                    <div class="col-md-4">
                        <label for="category" class="form-label fw-semibold">Kategori</label>
                        <input type="text" id="category" name="category" class="form-control" maxlength="100" value="{{ old('category', $guide->category) }}">
                    </div>
                    <div class="col-md-8">
                        <label for="slug" class="form-label fw-semibold">Slug (opsional)</label>
                        <input type="text" id="slug" name="slug" class="form-control font-monospace" maxlength="180" pattern="[a-z0-9-]+" value="{{ old('slug', $guide->slug) }}" placeholder="contoh: registrasi-akun">
                        <div class="form-text">Huruf kecil, angka, dan tanda hubung. Kosongkan untuk dibuat otomatis dari judul.</div>
                    </div>
                    <div class="col-md-4">
                        <label for="sort_order" class="form-label fw-semibold">Urutan</label>
                        <input type="number" id="sort_order" name="sort_order" class="form-control" min="0" max="9999" value="{{ old('sort_order', $guide->sort_order ?? 0) }}">
                    </div>
                    <div class="col-12">
                        <label for="summary" class="form-label fw-semibold">Ringkasan</label>
                        <textarea id="summary" name="summary" class="form-control" rows="2" maxlength="2000">{{ old('summary', $guide->summary) }}</textarea>
                    </div>
                    <div class="col-12">
                        <label for="content" class="form-label fw-semibold">Isi Panduan (HTML) <span class="text-danger">*</span></label>
                        <textarea id="content" name="content" class="form-control font-monospace" rows="14" required>{{ old('content', $guide->content) }}</textarea>
                        <div class="form-text">Gunakan subjudul H2/H3 untuk membentuk daftar isi otomatis. Tag yang tidak aman akan dibersihkan.</div>
                    </div>
                    <div class="col-md-6">
                        <label for="video_url" class="form-label fw-semibold">URL Video (opsional)</label>
                        <input type="url" id="video_url" name="video_url" class="form-control" maxlength="500" value="{{ old('video_url', $guide->video_url) }}" placeholder="https://...">
                    </div>
                    <div class="col-md-6">
                        <label for="pdf_file" class="form-label fw-semibold">Berkas PDF (opsional)</label>
                        <input type="file" id="pdf_file" name="pdf_file" class="form-control" accept="application/pdf">
                        @if ($guide->pdf_path)
                            <div class="form-text">PDF saat ini: <span class="font-monospace">{{ $guide->pdf_path }}</span></div>
                        @endif
                        <div class="form-text">Format PDF, maksimal 10 MB. Berkas disimpan di disk privat dan hanya dapat diunduh melalui route publik panduan.</div>
                    </div>
                    <div class="col-md-4">
                        <label for="status" class="form-label fw-semibold">Status Publikasi <span class="text-danger">*</span></label>
                        <select id="status" name="status" class="form-select" required>
                            @foreach ($statusOptions as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', $guide->status ?? 'draft') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="published_at" class="form-label fw-semibold">Jadwal Publikasi</label>
                        <input type="datetime-local" id="published_at" name="published_at" class="form-control" value="{{ old('published_at', $guide->published_at?->format('Y-m-d\TH:i')) }}">
                        <div class="form-text">Kosongkan untuk publikasi langsung saat status Published.</div>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white d-flex gap-2 justify-content-end">
                <a href="{{ route('admin.public-portal.guides.index') }}" class="btn btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan</button>
            </div>
        </div>
    </form>
@endsection
