@extends('layouts.app')

@section('title', 'Tambah Asesor')

@section('page-header')
    <x-page-header title="Tambah Asesor" subtitle="Buat profil asesor baru dan hubungkan dengan akun pengguna bila diperlukan.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Manajemen Asesor', 'url' => route('assessors.index')],
                ['label' => 'Tambah Asesor'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <form method="POST" action="{{ route('assessors.store') }}">
        @csrf
        <div class="card sim-card">
            <div class="card-body">
                @include('assessors._form', ['assessor' => null])
            </div>
            <div class="card-footer bg-white d-flex justify-content-end gap-2">
                <a href="{{ route('assessors.index') }}" class="btn btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Asesor</button>
            </div>
        </div>
    </form>
@endsection
