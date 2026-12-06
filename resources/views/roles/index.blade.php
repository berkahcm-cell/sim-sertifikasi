@extends('layouts.app')

@section('title', 'Role & Permission')

@section('page-header')
    <x-page-header title="Role & Permission" subtitle="Kelola role, kewenangan, dan jumlah pengguna yang terhubung.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Role & Permission'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @can('roles.create')
                <a href="{{ route('roles.create') }}" class="btn btn-primary">
                    <i class="bi bi-person-plus me-1"></i> Tambah Role
                </a>
            @endcan
            @can('permissions.view')
                <a href="{{ route('permissions.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-shield-lock me-1"></i> Daftar Permission
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('roles.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-lg-6">
                    <label for="search" class="form-label small fw-semibold">Cari role</label>
                    <input type="search" class="form-control" id="search" name="search"
                           value="{{ $filters['search'] ?? '' }}" placeholder="Nama role">
                </div>
                <div class="col-12 col-lg-6 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i> Cari</button>
                    <a href="{{ route('roles.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Daftar Role</span>
            <span class="badge text-bg-light fw-normal">{{ $roles->total() }} role</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sim-table">
                <thead>
                    <tr>
                        <th scope="col">No.</th>
                        <th scope="col">Role</th>
                        <th scope="col">Guard</th>
                        <th scope="col" class="text-center">Permission</th>
                        <th scope="col" class="text-center">Pengguna</th>
                        <th scope="col">Jenis</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($roles as $role)
                        @php
                            $enum = \App\Enums\UserRole::tryFrom($role->name);
                            $isCore = in_array($role->name, $coreRoles, true);
                        @endphp
                        <tr>
                            <td class="text-muted">{{ $roles->firstItem() + $loop->index }}</td>
                            <td>
                                <a href="{{ route('roles.show', $role) }}" class="fw-semibold text-decoration-none">
                                    {{ $enum?->label() ?? $role->name }}
                                </a>
                                <div class="small text-muted">{{ $role->name }}</div>
                            </td>
                            <td><span class="badge text-bg-light">{{ $role->guard_name }}</span></td>
                            <td class="text-center"><span class="badge sim-badge-soft rounded-pill">{{ $role->permissions_count }}</span></td>
                            <td class="text-center"><span class="badge sim-badge-soft rounded-pill">{{ $role->users_count }}</span></td>
                            <td>
                                @if ($isCore)
                                    <span class="badge text-bg-primary">Role inti</span>
                                @else
                                    <span class="badge text-bg-secondary">Kustom</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('roles.show', $role) }}" class="btn btn-outline-secondary" title="Detail"><i class="bi bi-eye"></i></a>
                                    @can('roles.update')
                                        <a href="{{ route('roles.edit', $role) }}" class="btn btn-outline-secondary" title="Edit role"><i class="bi bi-pencil"></i></a>
                                        <a href="{{ route('roles.permissions.edit', $role) }}" class="btn btn-outline-secondary" title="Atur permission"><i class="bi bi-shield-check"></i></a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="bi bi-person-badge fs-2 d-block mb-2"></i>
                                Tidak ada role yang sesuai dengan pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($roles->hasPages())
            <div class="card-footer bg-white">{{ $roles->links() }}</div>
        @endif
    </div>
@endsection
