@extends('layouts.app')

@section('title', 'Edit Mitra')

@section('page-header')
    <x-page-header title="Edit Mitra" :subtitle="'Perbarui data kelembagaan '.$mitra->name.'.'">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Manajemen Mitra', 'url' => route('mitras.index')],
                ['label' => $mitra->name, 'url' => route('mitras.show', $mitra)],
                ['label' => 'Edit'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <form method="POST" action="{{ route('mitras.update', $mitra) }}">
        @csrf
        @method('PUT')

        <div class="card sim-card">
            <div class="card-body">
                @include('mitras._form')
            </div>
            <div class="card-footer bg-white d-flex flex-wrap gap-2 justify-content-end">
                <a href="{{ route('mitras.show', $mitra) }}" class="btn btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i> Simpan Perubahan
                </button>
            </div>
        </div>
    </form>
@endsection
