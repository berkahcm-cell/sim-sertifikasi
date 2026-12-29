@extends('layouts.app')

@section('title', $title)

@section('page-header')
    <x-page-header :title="$title" :subtitle="$subtitle">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard'],
                ['label' => 'Admin Mitra'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    @include('dashboards._overview')
    <x-dashboard.filter :range="$range" />
    @include('dashboards._kpis')
    @include('dashboards._charts')
    @include('dashboards._tables')
    @include('dashboards._activity-actions')
@endsection
