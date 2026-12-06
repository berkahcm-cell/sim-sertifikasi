@extends('layouts.app')

@section('title', 'Edit Role')

@section('page-header')
    <x-page-header :title="'Edit Role '.(\App\Enums\UserRole::tryFrom($role->name)?->label() ?? $role->name)"
                   subtitle="Perbarui identitas role. Kewenangan dikelola pada halaman permission.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Role & Permission', 'url' => route('roles.index')],
                ['label' => $role->name, 'url' => route('roles.show', $role)],
                ['label' => 'Edit'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card sim-card">
                <div class="card-header">Informasi Role</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('roles.update', $role) }}">
                        @csrf
                        @method('PUT')
                        <div class="mb-3">
                            <label for="name" class="form-label fw-semibold">Nama role <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
                                   value="{{ old('name', $role->name) }}" required maxlength="50"
                                   @readonly($isCore)>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            @if ($isCore)
                                <div class="form-text text-warning-emphasis"><i class="bi bi-lock me-1"></i> Nama role inti tidak dapat diubah.</div>
                            @endif
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i> Simpan Perubahan</button>
                            <a href="{{ route('roles.show', $role) }}" class="btn btn-outline-secondary">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <h2 class="h6 fw-bold"><i class="bi bi-shield-check me-1 text-primary"></i> Hak Akses</h2>
                    <p class="small text-muted mb-3">Role ini saat ini memiliki <strong>{{ $role->permissions()->count() }}</strong> permission.</p>
                    @can('roles.update')
                        <a href="{{ route('roles.permissions.edit', $role) }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-sliders me-1"></i> Atur Permission
                        </a>
                    @endcan
                </div>
            </div>
        </div>
    </div>
@endsection
