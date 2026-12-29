@extends('layouts.app')

@section('title', $title)

@section('page-header')
    <x-page-header :title="$title" :subtitle="$subtitle">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard'],
                ['label' => 'Asesi'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    @include('dashboards._overview')
    @if (isset($registration_counts, $profile))
        <div class="row g-3 mb-1">
            <div class="col-lg-4">
                <div class="card sim-card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>Profil Asesi</span>
                        <span class="badge text-bg-{{ $profile['complete'] ? 'success' : 'warning' }}">
                            {{ $profile['complete'] ? 'Lengkap' : 'Belum lengkap' }}
                        </span>
                    </div>
                    <div class="card-body small">
                        <div class="fw-semibold fs-6">{{ $profile['name'] }}</div>
                        <div class="text-muted">{{ $profile['email'] }}</div>
                        <div class="text-muted">NIK: <span class="font-monospace">{{ $profile['nik'] }}</span></div>
                        <div class="text-muted">Telepon: {{ $profile['phone'] }}</div>
                        @if (! $profile['complete'])
                            <div class="alert alert-warning py-2 small mt-3 mb-2">
                                Lengkapi: {{ implode(', ', $profile['missing']) }}.
                            </div>
                        @endif
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <a href="{{ route('applicant.profile.edit') }}" class="btn btn-sm btn-outline-primary">Ubah Profil</a>
                            <a href="{{ route('registrations.my.create') }}" class="btn btn-sm btn-primary">Pendaftaran Baru</a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="row g-3">
                    <div class="col-6 col-xl-3"><x-dashboard.kpi-card label="Total Pendaftaran" :value="$registration_counts['total']" icon="bi-clipboard-data" variant="primary" :url="route('registrations.my.index')" /></div>
                    <div class="col-6 col-xl-3"><x-dashboard.kpi-card label="Draf" :value="$registration_counts['draft']" icon="bi-pencil-square" variant="secondary" :url="route('registrations.my.index')" /></div>
                    <div class="col-6 col-xl-3"><x-dashboard.kpi-card label="Dalam Proses" :value="$registration_counts['in_process']" icon="bi-hourglass-split" variant="info" :url="route('registrations.my.index')" /></div>
                    <div class="col-6 col-xl-3"><x-dashboard.kpi-card label="Perlu Revisi" :value="$registration_counts['revision']" icon="bi-exclamation-triangle" variant="warning" :url="route('registrations.my.index')" /></div>
                    <div class="col-6 col-xl-3"><x-dashboard.kpi-card label="Terverifikasi" :value="$registration_counts['verified']" icon="bi-check2-circle" variant="success" :url="route('registrations.my.index')" /></div>
                </div>
            </div>
        </div>
    @endif
    <x-dashboard.filter :range="$range" />
    @include('dashboards._kpis')
    @include('dashboards._progress')
    @include('dashboards._activity-actions')
@endsection
