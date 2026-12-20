@extends('layouts.app')

@section('title', 'Ubah Template Sertifikat')

@section('page-header')
    <x-page-header title="Ubah Template {{ $template->name }}" subtitle="Perubahan isi template akan menaikkan versi minor; template default tidak dapat dinonaktifkan.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Sertifikat Digital', 'url' => route('certificates.index')],
                ['label' => 'Template', 'url' => route('certificates.templates.index')],
                ['label' => $template->code],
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

    <div class="alert alert-info small">
        <i class="bi bi-info-circle me-1"></i>
        Versi saat ini: <strong>v{{ $template->version }}</strong>. Bila kode, nama, deskripsi, latar, tata letak,
        ukuran kertas, orientasi, atau label berubah, versi akan naik otomatis.
    </div>

    <div class="card sim-card">
        <div class="card-body">
            <form method="POST" action="{{ route('certificates.templates.update', $template) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @include('certificates.templates._form', ['template' => $template])
                <div class="d-flex gap-2 mt-3">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Perubahan</button>
                    <a href="{{ route('certificates.templates.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
