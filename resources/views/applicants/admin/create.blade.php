@extends('layouts.app')

@section('title', 'Tambah Asesi')

@section('page-header')
    <x-page-header title="Tambah Data Asesi" subtitle="Buat profil asesi baru, dengan akun, menautkan akun, atau tanpa akun.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Master Asesi', 'url' => route('applicants.index')],
                ['label' => 'Tambah'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('applicants.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <form method="POST" action="{{ route('applicants.store') }}" novalidate>
        @csrf
        @include('applicants.admin._form', ['applicant' => null])
        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('applicants.index') }}" class="btn btn-outline-secondary">Batal</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save me-1"></i> Simpan Data Asesi
            </button>
        </div>
    </form>
@endsection
