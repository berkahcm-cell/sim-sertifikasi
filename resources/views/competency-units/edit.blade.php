@extends('layouts.app')

@section('title', 'Edit Unit Kompetensi')

@section('page-header')
    <x-page-header title="Edit Unit Kompetensi" :subtitle="'Perbarui data '.$unit->title.'.'">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Unit Kompetensi', 'url' => route('competency-units.index')],
                ['label' => $unit->code, 'url' => route('competency-units.show', $unit)],
                ['label' => 'Edit'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    @if ($unit->hasOperationalHistory())
        <div class="alert alert-warning small">
            <i class="bi bi-exclamation-triangle me-1"></i>
            Unit ini sudah digunakan dalam proses sertifikasi. Skema dan kode unit tidak dapat diubah; field deskriptif dan status tetap dapat diperbarui.
        </div>
    @endif

    <form method="POST" action="{{ route('competency-units.update', $unit) }}">
        @csrf
        @method('PUT')

        <div class="card sim-card">
            <div class="card-body">
                @include('competency-units._form')
            </div>
            <div class="card-footer bg-white d-flex flex-wrap gap-2 justify-content-end">
                <a href="{{ route('competency-units.show', $unit) }}" class="btn btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i> Simpan Perubahan
                </button>
            </div>
        </div>
    </form>
@endsection
