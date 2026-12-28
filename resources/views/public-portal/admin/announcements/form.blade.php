@extends('layouts.app')

@php
    $editing = $announcement->exists;
    $statusOptions = \App\Modules\PublicPortal\Enums\PublicationStatus::options();
@endphp

@section('title', $editing ? 'Edit Pengumuman' : 'Tambah Pengumuman')

@section('page-header')
    <x-page-header :title="$editing ? 'Edit Pengumuman' : 'Tambah Pengumuman'" subtitle="Isi pengumuman disanitasi otomatis sebelum ditampilkan di portal publik.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Portal Publik', 'url' => route('admin.public-portal.dashboard')],
                ['label' => 'Pengumuman', 'url' => route('admin.public-portal.announcements.index')],
                ['label' => $editing ? 'Edit' : 'Tambah'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <x-flash />
    <form method="POST" action="{{ $editing ? route('admin.public-portal.announcements.update', $announcement) : route('admin.public-portal.announcements.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="card sim-card">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="title" class="form-label fw-semibold">Judul <span class="text-danger">*</span></label>
                        <input type="text" id="title" name="title" class="form-control" maxlength="200" required value="{{ old('title', $announcement->title) }}">
                    </div>
                    <div class="col-md-4">
                        <label for="slug" class="form-label fw-semibold">Slug (opsional)</label>
                        <input type="text" id="slug" name="slug" class="form-control font-monospace" maxlength="180" pattern="[a-z0-9-]+" value="{{ old('slug', $announcement->slug) }}">
                    </div>
                    <div class="col-12">
                        <label for="excerpt" class="form-label fw-semibold">Ringkasan</label>
                        <textarea id="excerpt" name="excerpt" class="form-control" rows="2" maxlength="2000">{{ old('excerpt', $announcement->excerpt) }}</textarea>
                    </div>
                    <div class="col-12">
                        <label for="body" class="form-label fw-semibold">Isi Pengumuman (HTML) <span class="text-danger">*</span></label>
                        <textarea id="body" name="body" class="form-control font-monospace" rows="10" required>{{ old('body', $announcement->body) }}</textarea>
                        <div class="form-text">Tag yang tidak aman akan dibersihkan. Jangan menempelkan skrip atau iframe.</div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-check form-switch mt-4 pt-2">
                            <input type="hidden" name="is_featured" value="0">
                            <input type="checkbox" class="form-check-input" id="is_featured" name="is_featured" value="1" @checked(old('is_featured', $announcement->is_featured))>
                            <label class="form-check-label" for="is_featured">Tandai sebagai pengumuman penting</label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label for="expires_at" class="form-label fw-semibold">Kedaluwarsa (opsional)</label>
                        <input type="datetime-local" id="expires_at" name="expires_at" class="form-control" value="{{ old('expires_at', $announcement->expires_at?->format('Y-m-d\TH:i')) }}">
                    </div>
                    <div class="col-md-4">
                        <label for="published_at" class="form-label fw-semibold">Jadwal Publikasi</label>
                        <input type="datetime-local" id="published_at" name="published_at" class="form-control" value="{{ old('published_at', $announcement->published_at?->format('Y-m-d\TH:i')) }}">
                    </div>
                    <div class="col-md-4">
                        <label for="status" class="form-label fw-semibold">Status Publikasi <span class="text-danger">*</span></label>
                        <select id="status" name="status" class="form-select" required>
                            @foreach ($statusOptions as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', $announcement->status ?? 'draft') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white d-flex gap-2 justify-content-end">
                <a href="{{ route('admin.public-portal.announcements.index') }}" class="btn btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan</button>
            </div>
        </div>
    </form>
@endsection
