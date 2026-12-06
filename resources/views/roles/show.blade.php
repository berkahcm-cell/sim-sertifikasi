@extends('layouts.app')

@section('title', 'Detail Role')

@php
    $roleLabel = \App\Enums\UserRole::tryFrom($role->name)?->label() ?? $role->name;
@endphp

@section('page-header')
    <x-page-header :title="'Detail Role '.$roleLabel" :subtitle="'Ringkasan kewenangan role '.$role->name.' pada guard '.$role->guard_name.'.'">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Role & Permission', 'url' => route('roles.index')],
                ['label' => $roleLabel],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @can('roles.update')
                <a href="{{ route('roles.permissions.edit', $role) }}" class="btn btn-primary">
                    <i class="bi bi-shield-check me-1"></i> Atur Permission
                </a>
                <a href="{{ route('roles.edit', $role) }}" class="btn btn-outline-secondary">
                    <i class="bi bi-pencil me-1"></i> Edit Role
                </a>
            @endcan
            <a href="{{ route('roles.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @if ($isSuperadmin)
        <div class="alert alert-info d-flex align-items-start gap-2">
            <i class="bi bi-shield-fill-check fs-5"></i>
            <div>
                <strong>Superadmin selalu memiliki seluruh permission.</strong>
                Daftar permission role ini dikunci oleh sistem dan tidak dapat dikurangi.
            </div>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary" style="width:3rem;height:3rem;">
                            <i class="bi bi-person-badge fs-4"></i>
                        </span>
                        <div>
                            <h2 class="h5 fw-bold mb-0">{{ $roleLabel }}</h2>
                            <code>{{ $role->name }}</code>
                        </div>
                    </div>

                    <div class="small">
                        <div class="d-flex justify-content-between py-1">
                            <span class="text-muted">Guard</span>
                            <span class="fw-semibold">{{ $role->guard_name }}</span>
                        </div>
                        <div class="d-flex justify-content-between py-1">
                            <span class="text-muted">Jenis</span>
                            <span class="badge {{ $isCore ? 'text-bg-primary' : 'text-bg-secondary' }}">{{ $isCore ? 'Role inti' : 'Role kustom' }}</span>
                        </div>
                        <div class="d-flex justify-content-between py-1">
                            <span class="text-muted">Permission</span>
                            <span class="fw-semibold">{{ count($permissionNames) }}</span>
                        </div>
                        <div class="d-flex justify-content-between py-1">
                            <span class="text-muted">Pengguna</span>
                            <span class="fw-semibold">{{ $users->total() }}</span>
                        </div>
                    </div>

                    @can('roles.delete')
                        @unless ($isCore)
                            <hr>
                            <form method="POST" action="{{ route('roles.destroy', $role) }}"
                                  onsubmit="return confirm('Hapus role {{ $role->name }}? Tindakan ini tidak dapat dibatalkan.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger w-100">
                                    <i class="bi bi-trash me-1"></i> Hapus Role
                                </button>
                            </form>
                        @endunless
                    @endcan
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card sim-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Permission Role</span>
                    <span class="badge text-bg-light fw-normal">{{ count($permissionNames) }} permission</span>
                </div>
                <div class="card-body">
                    @php $hasAny = count($permissionNames) > 0; @endphp
                    @if (! $hasAny && ! $isSuperadmin)
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-shield-slash fs-2 d-block mb-2"></i>
                            Role ini belum memiliki permission.
                        </div>
                    @else
                        <div class="row g-3">
                            @foreach ($groupedPermissions as $module => $group)
                                <div class="col-md-6">
                                    <div class="border rounded-3 p-3 h-100">
                                        <div class="fw-semibold mb-2">{{ $group['label'] }}</div>
                                        <ul class="list-unstyled small mb-0">
                                            @foreach ($group['permissions'] as $permission)
                                                @php $granted = in_array($permission['name'], $permissionNames, true); @endphp
                                                <li class="d-flex align-items-start gap-2 py-1">
                                                    <i class="bi {{ $granted ? 'bi-check-circle-fill text-success' : 'bi-dash-circle text-muted' }}"></i>
                                                    <span class="{{ $granted ? '' : 'text-muted' }}">
                                                        {{ $permission['label'] }}
                                                        <code class="ms-1 small">{{ $permission['name'] }}</code>
                                                    </span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="card sim-card mt-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Pengguna dengan Role Ini</span>
            <span class="small text-muted">Maksimal 10 per halaman</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Nama</th>
                        <th scope="col">Email</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td class="small text-muted">{{ $user->email }}</td>
                            <td>
                                <span class="badge rounded-pill text-bg-{{ $user->is_active ? 'success' : 'secondary' }}">
                                    {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="text-end">
                                @can('users.view')
                                    <a href="{{ route('users.show', $user) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">Belum ada pengguna dengan role ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())
            <div class="card-footer bg-white">{{ $users->links() }}</div>
        @endif
    </div>
@endsection
