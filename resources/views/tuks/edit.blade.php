@extends('layouts.app')

@section('title', 'Edit TUK')

@section('page-header')
    <x-page-header title="Edit TUK" :subtitle="'Perbarui profil '.$tuk->name.'.'">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Manajemen TUK', 'url' => route('tuks.index')],
                ['label' => $tuk->name, 'url' => route('tuks.show', $tuk)],
                ['label' => 'Edit'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <form method="POST" action="{{ route('tuks.update', $tuk) }}">
        @csrf
        @method('PUT')

        <div class="card sim-card">
            <div class="card-body">
                @include('tuks._form')
            </div>
            <div class="card-footer bg-white d-flex flex-wrap gap-2 justify-content-end">
                <a href="{{ route('tuks.show', $tuk) }}" class="btn btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i> Simpan Perubahan
                </button>
            </div>
        </div>
    </form>
@endsection
