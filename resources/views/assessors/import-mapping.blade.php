@extends('layouts.app')

@section('title', 'Pemetaan Kolom Import Asesor')

@section('page-header')
    <x-page-header title="Pemetaan Kolom Import Asesor" subtitle="Petakan header berkas ke kolom data asesor sebelum validasi.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Manajemen Asesor', 'url' => route('assessors.index')],
                ['label' => 'Import Asesor', 'url' => route('assessors.import.index')],
                ['label' => 'Pemetaan Kolom'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('assessors.import.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0 ps-4 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card sim-card">
        <div class="card-header">Pemetaan Kolom — {{ $batch->original_name }}</div>
        <div class="card-body">
            <p class="small text-muted">
                Header berkas tidak sepenuhnya dikenali otomatis. Pilih kolom berkas untuk setiap bidang wajib
                (Nomor Identitas Asesor, Nama Lengkap, Email). Bidang lain boleh dikosongkan.
            </p>
            <form method="POST" action="{{ route('assessors.import.mapping') }}">
                @csrf
                <input type="hidden" name="batch_token" value="{{ $batch->token }}">
                <div class="row g-3">
                    @foreach ($templateFields as $field)
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="mapping-{{ $field }}">
                                {{ $templateLabels[$field] ?? $field }}
                                @if (in_array($field, ['registration_number', 'name', 'email'], true))
                                    <span class="text-danger">*</span>
                                @endif
                            </label>
                            <select class="form-select" id="mapping-{{ $field }}" name="mapping[{{ $field }}]">
                                <option value="">— Tidak dipetakan —</option>
                                @foreach ($headers as $index => $header)
                                    <option value="{{ $index }}" @selected((int) old('mapping.'.$field, $mapping[$field] ?? -1) === $index)>
                                        Kolom {{ $index + 1 }}: {{ $header }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="mode">Mode Impor</label>
                        <select class="form-select" id="mode" name="mode">
                            <option value="add_only" @selected($mode === 'add_only')>Tambah data baru saja</option>
                            <option value="update_limited" @selected($mode === 'update_limited')>Tambah baru + perbarui kolom terbatas</option>
                        </select>
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search me-1"></i> Petakan &amp; Pratinjau Validasi
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
