@extends('layouts.app')

@section('title', 'Manajemen Pengguna')

@section('page-header')
    <x-page-header title="Manajemen Pengguna" subtitle="Kelola akun, role, organisasi, dan status pengguna.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Manajemen Pengguna'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @can('create', \App\Models\User::class)
                <a href="{{ route('users.create') }}" class="btn btn-primary">
                    <i class="bi bi-person-plus me-1"></i> Tambah Pengguna
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('users.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-lg-4">
                    <label for="search" class="form-label small fw-semibold">Cari</label>
                    <input type="search" class="form-control" id="search" name="search"
                           value="{{ $filters['search'] ?? '' }}" placeholder="Nama, email, username, atau telepon">
                </div>
                <div class="col-6 col-lg-2">
                    <label for="role" class="form-label small fw-semibold">Role</label>
                    <select class="form-select" id="role" name="role">
                        <option value="">Semua role</option>
                        @foreach ($roles as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['role'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label for="status" class="form-label small fw-semibold">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">Semua status</option>
                        <option value="active" @selected(($filters['status'] ?? '') === 'active')>Aktif</option>
                        <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Nonaktif</option>
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label for="mitra_id" class="form-label small fw-semibold">Mitra</label>
                    <select class="form-select" id="mitra_id" name="mitra_id">
                        <option value="">Semua mitra</option>
                        @foreach ($mitras as $mitra)
                            <option value="{{ $mitra->id }}" @selected((string) ($filters['mitra_id'] ?? '') === (string) $mitra->id)>{{ $mitra->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-funnel me-1"></i> Filter</button>
                    <a href="{{ route('users.index') }}" class="btn btn-outline-secondary" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Daftar Pengguna</span>
            <span class="badge text-bg-light fw-normal">{{ $users->total() }} pengguna</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sim-table">
                <thead>
                    <tr>
                        <th scope="col">No.</th>
                        <x-sort-header label="Nama" column="name" />
                        <x-sort-header label="Email" column="email" />
                        <th scope="col">Telepon</th>
                        <th scope="col">Role</th>
                        <th scope="col">Mitra / TUK</th>
                        <x-sort-header label="Status" column="is_active" />
                        <x-sort-header label="Terakhir Login" column="last_login_at" />
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td class="text-muted">{{ $users->firstItem() + $loop->index }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <x-user-avatar :user="$user" size="2rem" />
                                    <div>
                                        <a href="{{ route('users.show', $user) }}" class="fw-semibold text-decoration-none">{{ $user->name }}</a>
                                        @if ($user->username)
                                            <div class="small text-muted">{{ $user->username }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->phone ?: '—' }}</td>
                            <td><span class="badge sim-badge-soft rounded-pill">{{ $user->roleLabel() }}</span></td>
                            <td class="small">
                                <div>{{ $user->mitra?->name ?? '—' }}</div>
                                @if ($user->tuk)
                                    <div class="text-muted">TUK: {{ $user->tuk->name }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge rounded-pill text-bg-{{ $user->is_active ? 'success' : 'secondary' }}">
                                    {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="small text-muted">
                                {{ $user->last_login_at ? $user->last_login_at->translatedFormat('d M Y H:i') : 'Belum pernah' }}
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('users.show', $user) }}" class="btn btn-outline-secondary" title="Detail"><i class="bi bi-eye"></i></a>
                                    @can('update', $user)
                                        <a href="{{ route('users.edit', $user) }}" class="btn btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-5">
                                <i class="bi bi-people fs-2 d-block mb-2"></i>
                                Tidak ada pengguna yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())
            <div class="card-footer bg-white">
                {{ $users->links() }}
            </div>
        @endif
    </div>
@endsection

