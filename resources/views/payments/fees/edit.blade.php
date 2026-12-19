@extends('layouts.app')

@section('title', 'Edit Tarif Sertifikasi')

@section('page-header')
    <x-page-header title="Edit Tarif Sertifikasi" subtitle="Tarif yang sudah digunakan invoice tidak dapat diubah.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Tarif Sertifikasi', 'url' => route('admin.certification-fees.index')],
                ['label' => 'Edit'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    @include('payments._flash')
    @include('payments.fees._form', [
        'action' => route('admin.certification-fees.update', $fee),
        'method' => 'PUT',
        'fee' => $fee,
    ])
@endsection
