@extends('layouts.app')

@section('title', 'Pendaftaran Sertifikasi')

@section('page-header')
    <x-page-header title="Pendaftaran Sertifikasi" subtitle="Pilih skema, Mitra, dan TUK. Simpan sebagai draf lalu kirim untuk verifikasi.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Pendaftaran Saya', 'url' => route('registrations.my.index')],
                ['label' => 'Pendaftaran Baru'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <form method="POST" action="{{ route('registrations.my.store') }}">
        @csrf
        @include('registrations.my._form')
    </form>
@endsection
