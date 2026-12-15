@extends('layouts.app')

@section('title', 'Ubah Jadwal Asesmen')

@section('page-header')
    <x-page-header :title="'Ubah '.$schedule->displayNumber()" subtitle="Perbarui informasi jadwal. Perubahan penting tercatat pada riwayat.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Jadwal Asesmen', 'url' => route('assessment-schedules.index')],
                ['label' => $schedule->displayNumber(), 'url' => route('assessment-schedules.show', $schedule)],
                ['label' => 'Ubah'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <form method="POST" action="{{ route('assessment-schedules.update', $schedule) }}">
        @csrf
        @method('PUT')
        @include('assessment-schedules.admin._form')
    </form>
@endsection
