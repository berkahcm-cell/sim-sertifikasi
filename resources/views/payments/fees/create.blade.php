@extends('layouts.app')

@section('title', 'Tambah Tarif Sertifikasi')

@section('page-header')
    <x-page-header title="Tambah Tarif Sertifikasi" subtitle="Buat tarif baru untuk skema dan periode efektif tertentu.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Tarif Sertifikasi', 'url' => route('admin.certification-fees.index')],
                ['label' => 'Tambah'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    @include('payments._flash')
    @include('payments.fees._form', [
        'action' => route('admin.certification-fees.store'),
        'method' => 'POST',
        'fee' => null,
    ])
@endsection
