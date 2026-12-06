@extends('layouts.app')

@section('title', 'Edit Pengguna')

@section('page-header')
    <x-page-header title="Edit Pengguna" :subtitle="'Perbarui data akun '.$user->name.'.'">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Manajemen Pengguna', 'url' => route('users.index')],
                ['label' => $user->name, 'url' => route('users.show', $user)],
                ['label' => 'Edit'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <form method="POST" action="{{ route('users.update', $user) }}" novalidate>
        @csrf
        @method('PUT')
        <div class="card sim-card">
            <div class="card-header">Informasi Pengguna</div>
            <div class="card-body">
                @include('users._form')
            </div>
            <div class="card-footer bg-white d-flex flex-wrap justify-content-end gap-2">
                <a href="{{ route('users.show', $user) }}" class="btn btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Perubahan</button>
            </div>
        </div>
    </form>
@endsection
