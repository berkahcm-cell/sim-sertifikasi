@extends('layouts.app')

@section('title', 'Buat Jadwal Asesmen')

@section('page-header')
    <x-page-header title="Buat Jadwal Asesmen" subtitle="Tentukan skema, Mitra, TUK, waktu, kapasitas, dan lokasi asesmen.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Jadwal Asesmen', 'url' => route('assessment-schedules.index')],
                ['label' => 'Buat Jadwal'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <form method="POST" action="{{ route('assessment-schedules.store') }}">
        @csrf
        @include('assessment-schedules.admin._form')
    </form>
@endsection
