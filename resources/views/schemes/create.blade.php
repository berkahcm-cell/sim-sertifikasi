@extends('layouts.app')

@section('title', 'Tambah Skema Sertifikasi')

@section('page-header')
    <x-page-header title="Tambah Skema Sertifikasi" subtitle="Skema baru selalu dibuat sebagai draft sampai diajukan dan diverifikasi LSP.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Skema Sertifikasi', 'url' => route('schemes.index')],
                ['label' => 'Tambah Skema'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <form method="POST" action="{{ route('schemes.store') }}">
        @csrf

        <div class="card sim-card">
            <div class="card-body">
                @include('schemes._form')
            </div>
            <div class="card-footer bg-white d-flex flex-wrap gap-2 justify-content-end">
                <a href="{{ route('schemes.index') }}" class="btn btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i> Simpan sebagai Draft
                </button>
            </div>
        </div>
    </form>
@endsection
