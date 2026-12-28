@extends('layouts.app')

@php
    $editing = $faq->exists;
    $statusOptions = \App\Modules\PublicPortal\Enums\PublicationStatus::options();
@endphp

@section('title', $editing ? 'Edit FAQ' : 'Tambah FAQ')

@section('page-header')
    <x-page-header :title="$editing ? 'Edit FAQ' : 'Tambah FAQ'">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Portal Publik', 'url' => route('admin.public-portal.dashboard')],
                ['label' => 'FAQ', 'url' => route('admin.public-portal.faqs.index')],
                ['label' => $editing ? 'Edit' : 'Tambah'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <x-flash />
    <form method="POST" action="{{ $editing ? route('admin.public-portal.faqs.update', $faq) : route('admin.public-portal.faqs.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="card sim-card">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label for="question" class="form-label fw-semibold">Pertanyaan <span class="text-danger">*</span></label>
                        <input type="text" id="question" name="question" class="form-control" maxlength="255" required value="{{ old('question', $faq->question) }}">
                    </div>
                    <div class="col-12">
                        <label for="answer" class="form-label fw-semibold">Jawaban <span class="text-danger">*</span></label>
                        <textarea id="answer" name="answer" class="form-control" rows="5" maxlength="20000" required>{{ old('answer', $faq->answer) }}</textarea>
                    </div>
                    <div class="col-md-4">
                        <label for="category" class="form-label fw-semibold">Kategori</label>
                        <input type="text" id="category" name="category" class="form-control" maxlength="100" value="{{ old('category', $faq->category) }}">
                    </div>
                    <div class="col-md-4">
                        <label for="sort_order" class="form-label fw-semibold">Urutan</label>
                        <input type="number" id="sort_order" name="sort_order" class="form-control" min="0" max="9999" value="{{ old('sort_order', $faq->sort_order ?? 0) }}">
                    </div>
                    <div class="col-md-4">
                        <label for="status" class="form-label fw-semibold">Status Publikasi <span class="text-danger">*</span></label>
                        <select id="status" name="status" class="form-select" required>
                            @foreach ($statusOptions as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', $faq->status ?? 'draft') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="published_at" class="form-label fw-semibold">Jadwal Publikasi</label>
                        <input type="datetime-local" id="published_at" name="published_at" class="form-control" value="{{ old('published_at', $faq->published_at?->format('Y-m-d\TH:i')) }}">
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white d-flex gap-2 justify-content-end">
                <a href="{{ route('admin.public-portal.faqs.index') }}" class="btn btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan</button>
            </div>
        </div>
    </form>
@endsection
