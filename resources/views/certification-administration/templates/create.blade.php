@extends('layouts.app')

@section('title', 'Buat Template Dokumen')

@section('page-header')
    <x-page-header title="Buat Template Dokumen" subtitle="Tambahkan template internal baru untuk salah satu dari 7 jenis dokumen administrasi asesmen.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.assessment-admin.dashboard')],
                ['label' => 'Template Dokumen', 'url' => route('admin.assessment-admin.templates.index')],
                ['label' => 'Buat'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.assessment-admin.templates.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.assessment-admin.templates.store') }}" novalidate>
        @csrf
        @include('certification-administration.templates._form', [
            'template' => $template,
            'typeOptions' => $typeOptions,
            'signers' => $signers,
        ])
        <div class="d-flex flex-wrap justify-content-end gap-2">
            <a href="{{ route('admin.assessment-admin.templates.index') }}" class="btn btn-outline-secondary">Batal</a>
            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Template</button>
        </div>
    </form>
@endsection
