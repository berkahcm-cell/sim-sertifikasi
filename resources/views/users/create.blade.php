@extends('layouts.app')

@section('title', 'Tambah Pengguna')

@section('page-header')
    <x-page-header title="Tambah Pengguna" subtitle="Buat akun baru beserta role dan organisasinya.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Manajemen Pengguna', 'url' => route('users.index')],
                ['label' => 'Tambah'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <form method="POST" action="{{ route('users.store') }}" novalidate>
        @csrf
        <div class="card sim-card">
            <div class="card-header">Informasi Pengguna</div>
            <div class="card-body">
                @include('users._form')
            </div>
            <div class="card-footer bg-white d-flex flex-wrap justify-content-end gap-2">
                <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Pengguna</button>
            </div>
        </div>
    </form>
@endsection
