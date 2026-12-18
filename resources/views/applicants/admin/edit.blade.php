@extends('layouts.app')

@section('title', 'Edit Asesi')

@section('page-header')
    <x-page-header title="Edit Data Asesi" :subtitle="($applicant->applicant_number ?? '-').' — '.$applicant->name">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Master Asesi', 'url' => route('applicants.index')],
                ['label' => 'Edit'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('applicants.show', $applicant) }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Detail
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @php($identityLocked = ! auth()->user()->can('applicants.update_identity'))
    @if ($identityLocked)
        <div class="alert alert-info d-flex gap-2" role="alert">
            <i class="bi bi-info-circle-fill mt-1"></i>
            <div class="small">
                Anda tidak memiliki izin <code>applicants.update_identity</code>. Field identitas hanya dapat dibaca;
                perubahan identitas harus melalui permintaan dan review Admin LSP.
            </div>
        </div>
    @else
        <div class="alert alert-warning d-flex gap-2" role="alert">
            <i class="bi bi-shield-exclamation mt-1"></i>
            <div class="small">
                Perubahan data identitas dicatat pada riwayat perubahan identitas dan audit log dengan NIK disamarkan.
                Snapshot transaksi pendaftaran/sertifikat yang sudah ada tidak diubah.
            </div>
        </div>
    @endif

    <form id="applicant-edit-form" method="POST" action="{{ route('applicants.update', $applicant) }}" novalidate>
        @csrf
        @method('PUT')
        @include('applicants.admin._form', ['applicant' => $applicant, 'identityLocked' => $identityLocked])
    </form>

    <div class="d-flex justify-content-end gap-2">
        <a href="{{ route('applicants.show', $applicant) }}" class="btn btn-outline-secondary">Batal</a>
        <button type="submit" form="applicant-edit-form" class="btn btn-primary">
            <i class="bi bi-save me-1"></i> Simpan Perubahan
        </button>
    </div>
@endsection
