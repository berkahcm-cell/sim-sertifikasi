@extends('layouts.app')

@section('title', 'Riwayat Backup')

@section('page-header')
    <x-page-header title="Riwayat Backup" subtitle="Daftar seluruh arsip backup database, file, dan full backup beserta status, checksum, verifikasi, penyimpanan, dan pengguna pembuatnya.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Backup & Restore', 'url' => route('admin.backup-restore.dashboard')],
                ['label' => 'Riwayat Backup'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @php
                $historyUser = auth()->user();
                $historyCanCreate = ($historyUser?->can('backup.manage') ?? false)
                    || ($historyUser?->can('backup.create') ?? false)
                    || ($historyUser?->can('backup.create_database') ?? false)
                    || ($historyUser?->can('backup.create_files') ?? false)
                    || ($historyUser?->can('backup.create_full') ?? false);
            @endphp
            @if ($historyCanCreate)
                <a href="{{ route('admin.backup-restore.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> Buat Backup Baru</a>
            @endif
            <a href="{{ route('admin.backup-restore.dashboard') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-speedometer2 me-1"></i> Dashboard</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('backup-restore._nav')

    <div class="card sim-card mb-3">
        <div class="card-body">
            @include('backup-restore._filters', [
                'action' => route('admin.backup-restore.history.index'),
                'filters' => $filters,
                'typeOptions' => $typeOptions,
                'statusOptions' => $statusOptions,
                'userOptions' => $userOptions,
                'diskOptions' => $diskOptions,
            ])
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-clock-history me-1"></i> Daftar Backup</span>
            <span class="badge text-bg-light border">Total {{ $records->total() }} backup</span>
        </div>
        @include('backup-restore._records-table', ['records' => $records, 'diskOptions' => $diskOptions])
    </div>
@endsection
