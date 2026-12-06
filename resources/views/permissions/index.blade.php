@extends('layouts.app')

@section('title', 'Daftar Permission')

@section('page-header')
    <x-page-header title="Daftar Permission" subtitle="Katalog permission sistem yang dikelompokkan berdasarkan modul.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Role & Permission', 'url' => route('roles.index')],
                ['label' => 'Permission'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @can('roles.view')
                <a href="{{ route('roles.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-person-badge me-1"></i> Daftar Role
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('permissions.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-lg-5">
                    <label for="search" class="form-label small fw-semibold">Cari permission</label>
                    <input type="search" class="form-control" id="search" name="search"
                           value="{{ $filters['search'] ?? '' }}" placeholder="contoh: registrations.verify">
                </div>
                <div class="col-12 col-lg-4">
                    <label for="module" class="form-label small fw-semibold">Modul</label>
                    <select class="form-select" id="module" name="module">
                        <option value="">Semua modul</option>
                        @foreach ($moduleKeys as $moduleKey)
                            <option value="{{ $moduleKey }}" @selected(($filters['module'] ?? '') === $moduleKey)>
                                {{ \App\Support\Rbac\PermissionCatalog::moduleLabel($moduleKey) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-lg-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-funnel me-1"></i> Filter</button>
                    <a href="{{ route('permissions.index') }}" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="text-muted small">Total permission pada katalog: <strong>{{ $totalPermissions }}</strong></span>
        <span class="badge text-bg-light fw-normal">{{ count($groups) }} modul</span>
    </div>

    <div class="row g-3">
        @forelse ($groups as $module => $group)
            <div class="col-lg-6">
                <div class="card sim-card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>{{ $group['label'] }}</span>
                        <span class="badge text-bg-light fw-normal">{{ count($group['permissions']) }}</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Permission</th>
                                    <th scope="col">Keterangan</th>
                                    <th scope="col" class="text-center">Role</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($group['permissions'] as $permission)
                                    <tr>
                                        <td><code class="small">{{ $permission['model']->name }}</code></td>
                                        <td class="small">{{ $permission['label'] }}</td>
                                        <td class="text-center">
                                            <span class="badge sim-badge-soft rounded-pill">{{ $permission['roles_count'] }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card sim-card">
                    <div class="card-body text-center text-muted py-5">
                        <i class="bi bi-shield-slash fs-2 d-block mb-2"></i>
                        Tidak ada permission yang sesuai dengan filter.
                    </div>
                </div>
            </div>
        @endforelse
    </div>
@endsection
