@extends('layouts.app')

@section('title', 'Tambah Unit Kompetensi')

@section('page-header')
    <x-page-header title="Tambah Unit Kompetensi" subtitle="Unit kompetensi selalu terikat pada satu skema sertifikasi.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Unit Kompetensi', 'url' => route('competency-units.index')],
                ['label' => 'Tambah Unit'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <form method="POST" action="{{ route('competency-units.store') }}">
        @csrf

        <div class="card sim-card">
            <div class="card-body">
                @include('competency-units._form')
            </div>
            <div class="card-footer bg-white d-flex flex-wrap gap-2 justify-content-end">
                <a href="{{ route('competency-units.index') }}" class="btn btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i> Simpan Unit
                </button>
            </div>
        </div>
    </form>
@endsection
