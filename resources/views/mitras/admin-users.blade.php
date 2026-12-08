@extends('layouts.app')

@section('title', 'Akun Admin Mitra')

@section('page-header')
    <x-page-header title="Akun Admin Mitra" :subtitle="'Akun pengguna yang terhubung ke '.$mitra->name.'.'">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Manajemen Mitra', 'url' => route('mitras.index')],
                ['label' => $mitra->name, 'url' => route('mitras.show', $mitra)],
                ['label' => 'Akun Admin Mitra'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('mitras.show', $mitra) }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Detail
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="alert alert-info small">
        <i class="bi bi-shield-lock me-1"></i>
        Akun Admin Mitra hanya terhubung ke satu mitra. Password tidak pernah ditampilkan; akun baru menerima tautan
        aktivasi/reset password melalui email.
    </div>

    <div class="card sim-card mb-3">
        <div class="card-header">Buat Akun Admin Mitra Baru</div>
        <div class="card-body">
            <form method="POST" action="{{ route('mitras.admin-users.store', $mitra) }}">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-12 col-md-4">
                        <label for="name" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
                               value="{{ old('name') }}" required maxlength="150">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="email" class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email"
                               value="{{ old('email') }}" required maxlength="150">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-3">
                        <label for="phone" class="form-label fw-semibold">Telepon</label>
                        <input type="text" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone"
                               value="{{ old('phone') }}" maxlength="30">
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-1">
                        <button type="submit" class="btn btn-primary w-100" title="Buat akun">
                            <i class="bi bi-person-plus"></i>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Daftar Akun</span>
            <span class="badge text-bg-light fw-normal">{{ $adminUsers->count() }} akun</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sim-table">
                <thead>
                    <tr>
                        <th scope="col">Nama</th>
                        <th scope="col">Email</th>
                        <th scope="col">Telepon</th>
                        <th scope="col">Status</th>
                        <th scope="col">Terakhir Login</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($adminUsers as $adminUser)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $adminUser->name }}</div>
                                <div class="small text-muted">{{ $adminUser->roleLabel() }}</div>
                            </td>
                            <td class="small">{{ $adminUser->email }}</td>
                            <td class="small">{{ $adminUser->phone ?: '-' }}</td>
                            <td>
                                <span class="badge rounded-pill text-bg-{{ $adminUser->is_active ? 'success' : 'secondary' }}">
                                    {{ $adminUser->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="small text-muted">
                                {{ $adminUser->last_login_at?->format('d-m-Y H:i') ?? 'Belum pernah' }}
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    @can('view', $adminUser)
                                        <a href="{{ route('users.show', $adminUser) }}" class="btn btn-outline-secondary" title="Detail pengguna">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    @endcan
                                    @can('update', $adminUser)
                                        <a href="{{ route('users.edit', $adminUser) }}" class="btn btn-outline-secondary" title="Edit pengguna">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    @endcan
                                    <form method="POST" action="{{ route('mitras.admin-users.reset-password', [$mitra, $adminUser->id]) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-secondary" title="Kirim tautan reset password">
                                            <i class="bi bi-envelope-arrow-up"></i>
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('mitras.admin-users.status', [$mitra, $adminUser->id]) }}"
                                          onsubmit="return confirm('{{ $adminUser->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun ini?');">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="is_active" value="{{ $adminUser->is_active ? 0 : 1 }}">
                                        <button type="submit" class="btn btn-outline-{{ $adminUser->is_active ? 'danger' : 'success' }}"
                                                title="{{ $adminUser->is_active ? 'Nonaktifkan akun' : 'Aktifkan akun' }}">
                                            <i class="bi bi-{{ $adminUser->is_active ? 'person-slash' : 'person-check' }}"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                <i class="bi bi-people fs-2 d-block mb-2"></i>
                                Belum ada akun Admin Mitra yang terhubung.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
