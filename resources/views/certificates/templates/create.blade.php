@extends('layouts.app')

@section('title', 'Tambah Template Sertifikat')

@section('page-header')
    <x-page-header title="Tambah Template Sertifikat" subtitle="Buat template baru dengan kode unik, ukuran kertas, orientasi, dan label dokumen.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Sertifikat Digital', 'url' => route('certificates.index')],
                ['label' => 'Template', 'url' => route('certificates.templates.index')],
                ['label' => 'Tambah'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('certificates.templates.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('certificates._flash')

    <div class="card sim-card">
        <div class="card-body">
            <form method="POST" action="{{ route('certificates.templates.store') }}" enctype="multipart/form-data">
                @csrf
                @include('certificates.templates._form', ['template' => $template])
                <div class="d-flex gap-2 mt-3">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Template</button>
                    <a href="{{ route('certificates.templates.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
