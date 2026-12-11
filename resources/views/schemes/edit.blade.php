@extends('layouts.app')

@section('title', 'Edit Skema Sertifikasi')

@section('page-header')
    <x-page-header title="Edit Skema Sertifikasi" :subtitle="'Perbarui data '.$scheme->name.'.'">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Skema Sertifikasi', 'url' => route('schemes.index')],
                ['label' => $scheme->name, 'url' => route('schemes.show', $scheme)],
                ['label' => 'Edit'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    @if ($scheme->hasOperationalHistory())
        <div class="alert alert-warning small">
            <i class="bi bi-exclamation-triangle me-1"></i>
            Skema ini sudah digunakan dalam transaksi sertifikasi. Perubahan identitas akan ditolak; gunakan aksi
            <strong>Buat Versi Baru</strong> dari halaman detail agar rekaman lama tetap merujuk data yang benar.
        </div>
    @endif

    <form method="POST" action="{{ route('schemes.update', $scheme) }}">
        @csrf
        @method('PUT')

        <div class="card sim-card">
            <div class="card-body">
                @include('schemes._form')
            </div>
            <div class="card-footer bg-white d-flex flex-wrap gap-2 justify-content-end">
                <a href="{{ route('schemes.show', $scheme) }}" class="btn btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i> Simpan Perubahan
                </button>
            </div>
        </div>
    </form>
@endsection
