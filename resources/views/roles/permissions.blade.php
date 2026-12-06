@extends('layouts.app')

@section('title', 'Atur Permission Role')

@php
    $roleLabel = \App\Enums\UserRole::tryFrom($role->name)?->label() ?? $role->name;
@endphp

@section('page-header')
    <x-page-header :title="'Atur Permission '.$roleLabel"
                   subtitle="Pilih kewenangan yang dimiliki role ini. Perubahan langsung memengaruhi otorisasi backend.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Role & Permission', 'url' => route('roles.index')],
                ['label' => $roleLabel, 'url' => route('roles.show', $role)],
                ['label' => 'Permission'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('roles.show', $role) }}" class="btn btn-outline-secondary">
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
                <strong>Role Superadmin bersifat mutlak.</strong>
                Seluruh permission selalu aktif agar tidak ada kondisi sistem tanpa administrator.
                Daftar di bawah hanya ditampilkan untuk transparansi.
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('roles.permissions.update', $role) }}">
        @csrf
        @method('PUT')

        <div class="card sim-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Permission per Modul</span>
                <span class="small text-muted">Role: <code>{{ $role->name }}</code></span>
            </div>
            <div class="card-body">
                @error('permissions')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror
                @error('permissions.*')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror

                @include('roles._permission-groups', [
                    'groupedPermissions' => $groupedPermissions,
                    'permissionNames' => $permissionNames,
                    'disabled' => $isSuperadmin,
                ])
            </div>
            @unless ($isSuperadmin)
                <div class="card-footer bg-white d-flex justify-content-end gap-2">
                    <a href="{{ route('roles.show', $role) }}" class="btn btn-outline-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check2 me-1"></i> Simpan Permission
                    </button>
                </div>
            @endunless
        </div>
    </form>
@endsection
