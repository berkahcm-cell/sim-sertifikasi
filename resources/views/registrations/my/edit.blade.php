@extends('layouts.app')

@section('title', 'Ubah Draf Pendaftaran')

@section('page-header')
    <x-page-header title="Ubah Draf Pendaftaran" subtitle="Perubahan hanya diizinkan selama status masih Draf atau Perlu Revisi.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Pendaftaran Saya', 'url' => route('registrations.my.index')],
                ['label' => $registration->displayNumber(), 'url' => route('registrations.my.show', $registration)],
                ['label' => 'Ubah'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <form method="POST" action="{{ route('registrations.my.update', $registration) }}">
        @csrf
        @method('PUT')
        @include('registrations.my._form')
    </form>
@endsection
