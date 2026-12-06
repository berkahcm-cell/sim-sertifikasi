@extends('layouts.app')

@section('title', 'Detail Pengguna')

@section('page-header')
    <x-page-header title="Detail Pengguna" :subtitle="'Informasi akun '.$user->name.'.'">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Manajemen Pengguna', 'url' => route('users.index')],
                ['label' => $user->name],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @can('update', $user)
                <a href="{{ route('users.edit', $user) }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i> Edit Pengguna</a>
            @endcan
            <a href="{{ route('users.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @php
        $isSelf = $actor && $actor->is($user);
        $isLastActiveSuperadmin = $user->hasRole(\App\Enums\UserRole::Superadmin->value)
            && $user->is_active
            && $activeSuperadmins <= 1;
    @endphp

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card sim-card h-100">
                <div class="card-body text-center">
                    <div class="mb-3">
                        <x-user-avatar :user="$user" size="5rem" />
                    </div>
                    <h2 class="h5 fw-bold mb-1">{{ $user->name }}</h2>
                    <div class="text-muted small mb-2">{{ $user->email }}</div>
                    <span class="badge sim-badge-soft rounded-pill mb-2">{{ $user->roleLabel() }}</span>
                    <div>
                        <span class="badge rounded-pill text-bg-{{ $user->is_active ? 'success' : 'secondary' }}">
                            {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>

                    <hr>

                    <div class="text-start small">
                        <div class="d-flex justify-content-between py-1">
                            <span class="text-muted">Username</span>
                            <span class="fw-semibold">{{ $user->username ?: '—' }}</span>
                        </div>
                        <div class="d-flex justify-content-between py-1">
                            <span class="text-muted">Telepon</span>
                            <span class="fw-semibold">{{ $user->phone ?: '—' }}</span>
                        </div>
                        <div class="d-flex justify-content-between py-1">
                            <span class="text-muted">Mitra</span>
                            <span class="fw-semibold text-end">{{ $user->mitra?->name ?? '—' }}</span>
                        </div>
                        <div class="d-flex justify-content-between py-1">
                            <span class="text-muted">TUK</span>
                            <span class="fw-semibold text-end">{{ $user->tuk?->name ?? '—' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card sim-card mb-3">
                <div class="card-header">Informasi Akun</div>
                <div class="card-body">
                    <div class="row g-3 small">
                        <div class="col-sm-6">
                            <div class="text-muted">Status email</div>
                            <div class="fw-semibold">
                                @if ($user->email_verified_at)
                                    <i class="bi bi-patch-check-fill text-success me-1"></i> Terverifikasi
                                @else
                                    <i class="bi bi-exclamation-circle text-warning me-1"></i> Belum terverifikasi
                                @endif
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted">Terakhir login</div>
                            <div class="fw-semibold">
                                {{ $user->last_login_at ? $user->last_login_at->translatedFormat('d F Y, H:i') : 'Belum pernah' }}
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted">Dibuat</div>
                            <div class="fw-semibold">{{ $user->created_at?->translatedFormat('d F Y, H:i') }}</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted">Terakhir diperbarui</div>
                            <div class="fw-semibold">{{ $user->updated_at?->translatedFormat('d F Y, H:i') }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card sim-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Status Akun</span>
                </div>
                <div class="card-body">
                    @if ($isSelf)
                        <p class="small text-muted mb-0"><i class="bi bi-info-circle me-1"></i> Anda tidak dapat menonaktifkan akun sendiri.</p>
                    @elseif ($isLastActiveSuperadmin)
                        <p class="small text-muted mb-0"><i class="bi bi-shield-exclamation me-1"></i> Superadmin aktif terakhir tidak dapat dinonaktifkan tanpa pengganti yang aman.</p>
                    @else
                        <form method="POST" action="{{ route('users.status', $user) }}" class="d-flex align-items-center gap-2"
                              onsubmit="return confirm('{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun ini?');">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="is_active" value="{{ $user->is_active ? 0 : 1 }}">
                            <span class="small text-muted me-auto">
                                {{ $user->is_active ? 'Nonaktifkan akun agar tidak dapat masuk ke sistem.' : 'Aktifkan kembali akun agar dapat masuk ke sistem.' }}
                            </span>
                            <button type="submit" class="btn btn-sm btn-{{ $user->is_active ? 'outline-danger' : 'success' }}">
                                <i class="bi bi-{{ $user->is_active ? 'person-slash' : 'person-check' }} me-1"></i>
                                {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="card sim-card mt-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Riwayat Login</span>
            <span class="small text-muted">Maksimal 10 catatan terbaru</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Waktu</th>
                        <th scope="col">Status</th>
                        <th scope="col">IP Address</th>
                        <th scope="col">Perangkat</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($loginLogs as $log)
                        <tr>
                            <td class="small">{{ $log->created_at?->translatedFormat('d M Y, H:i:s') }}</td>
                            <td>
                                <span class="badge rounded-pill text-bg-{{ $log->status->badgeClass() }}">{{ $log->status->label() }}</span>
                            </td>
                            <td class="small text-muted">{{ $log->ip_address ?: '—' }}</td>
                            <td class="small text-muted text-truncate" style="max-width: 22rem;">{{ $log->user_agent ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">Belum ada riwayat login.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
