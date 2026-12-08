@extends('layouts.app')

@section('title', 'Tambah Mitra')

@section('page-header')
    <x-page-header title="Tambah Mitra" subtitle="Mitra baru selalu dibuat sebagai draft sampai diajukan untuk verifikasi.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Manajemen Mitra', 'url' => route('mitras.index')],
                ['label' => 'Tambah Mitra'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <form method="POST" action="{{ route('mitras.store') }}">
        @csrf

        <div class="card sim-card">
            <div class="card-body">
                @include('mitras._form')
            </div>
            <div class="card-footer bg-white d-flex flex-wrap gap-2 justify-content-end">
                <a href="{{ route('mitras.index') }}" class="btn btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i> Simpan sebagai Draft
                </button>
            </div>
        </div>
    </form>
@endsection
