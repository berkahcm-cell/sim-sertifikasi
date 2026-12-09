@extends('layouts.app')

@section('title', 'Edit Asesor')

@section('page-header')
    <x-page-header :title="'Edit '.$assessor->name" subtitle="Perbarui identitas, kontak, relasi, dan masa berlaku asesor.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Manajemen Asesor', 'url' => route('assessors.index')],
                ['label' => $assessor->name, 'url' => route('assessors.show', $assessor)],
                ['label' => 'Edit'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <form method="POST" action="{{ route('assessors.update', $assessor) }}">
        @csrf
        @method('PUT')
        <div class="card sim-card">
            <div class="card-body">
                @include('assessors._form', ['assessor' => $assessor])
            </div>
            <div class="card-footer bg-white d-flex justify-content-end gap-2">
                <a href="{{ route('assessors.show', $assessor) }}" class="btn btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Perubahan</button>
            </div>
        </div>
    </form>
@endsection
