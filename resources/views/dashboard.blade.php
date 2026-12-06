@extends('layouts.app')

@section('title', 'Dashboard')

@section('page-header')
    <x-page-header
        title="Dashboard"
        subtitle="Ringkasan akun dan kesiapan modul SIM-SERTI KOMSINDO."
    >
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <div class="row g-3 mb-3">
        <div class="col-12">
            <div class="card sim-card border-0 overflow-hidden">
                <div class="card-body p-4 p-lg-5" style="background: linear-gradient(120deg, #eff6ff 0%, #ffffff 62%);">
                    <div class="row align-items-center g-4">
                        <div class="col-lg-8">
                            <span class="badge sim-badge-soft rounded-pill mb-2">Sprint 03 &middot; Autentikasi</span>
                            <h2 class="h4 fw-bold mb-2">Selamat datang, {{ $user->name }}</h2>
                            <p class="text-muted mb-3">
                                Anda masuk sebagai <span class="fw-semibold text-sim-primary">{{ $user->roleLabel() }}</span>.
                                Gunakan menu navigasi untuk mengakses profil dan modul yang tersedia.
                            </p>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="{{ route('profile.show') }}" class="btn btn-primary">
                                    <i class="bi bi-person-circle me-1"></i> Profil Saya
                                </a>
                                @if ($user->canManageUsers())
                                    <a href="{{ route('users.index') }}" class="btn btn-outline-primary">
                                        <i class="bi bi-people me-1"></i> Manajemen Pengguna
                                    </a>
                                @endif
                                <a href="{{ route('health') }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">
                                    <i class="bi bi-heart-pulse me-1"></i> Status Sistem
                                </a>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="sim-module-item bg-white">
                                <div class="d-flex align-items-center gap-3">
                                    <x-user-avatar :user="$user" size="3rem" />
                                    <div class="min-w-0">
                                        <div class="fw-bold text-truncate">{{ $user->name }}</div>
                                        <div class="small text-muted text-truncate">{{ $user->email }}</div>
                                    </div>
                                </div>
                                <hr class="my-3">
                                <div class="small d-flex justify-content-between py-1">
                                    <span class="text-muted">Role</span>
                                    <span class="fw-semibold">{{ $user->roleLabel() }}</span>
                                </div>
                                <div class="small d-flex justify-content-between py-1">
                                    <span class="text-muted">Login terakhir</span>
                                    <span class="fw-semibold">
                                        {{ $user->last_login_at ? $user->last_login_at->translatedFormat('d M Y, H:i') : '—' }}
                                    </span>
                                </div>
                                <div class="small d-flex justify-content-between py-1">
                                    <span class="text-muted">Status</span>
                                    <span class="badge rounded-pill text-bg-{{ $user->is_active ? 'success' : 'secondary' }}">
                                        {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </div>
                                @if ($user->mitra)
                                    <div class="small d-flex justify-content-between py-1">
                                        <span class="text-muted">Mitra</span>
                                        <span class="fw-semibold text-end">{{ $user->mitra->name }}</span>
                                    </div>
                                @endif
                                @if ($user->tuk)
                                    <div class="small d-flex justify-content-between py-1">
                                        <span class="text-muted">TUK</span>
                                        <span class="fw-semibold text-end">{{ $user->tuk->name }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card sim-card h-100">
                <div class="card-header">Modul Aplikasi</div>
                <div class="card-body">
                    <div class="row g-2">
                        @foreach ($modules as $module)
                            <div class="col-sm-6">
                                <div class="sim-module-item d-flex align-items-center gap-3">
                                    <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary" style="width: 2.4rem; height: 2.4rem;">
                                        <i class="bi {{ $module['icon'] }}"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="fw-semibold text-truncate">{{ $module['name'] }}</div>
                                        <div class="small text-muted">Sprint {{ $module['sprint'] }}</div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card sim-card h-100">
                <div class="card-header">Keamanan &amp; Akses</div>
                <div class="card-body small">
                    <div class="d-flex gap-3 py-2 border-bottom">
                        <i class="bi bi-shield-check text-success fs-5"></i>
                        <div>
                            <div class="fw-semibold">Sesi terautentikasi</div>
                            <div class="text-muted">Dashboard hanya dapat diakses setelah login.</div>
                        </div>
                    </div>
                    <div class="d-flex gap-3 py-2 border-bottom">
                        <i class="bi bi-clock-history text-primary fs-5"></i>
                        <div>
                            <div class="fw-semibold">Riwayat login tercatat</div>
                            <div class="text-muted">Aktivitas masuk dipantau untuk keamanan akun.</div>
                        </div>
                    </div>
                    <div class="d-flex gap-3 py-2">
                        <i class="bi bi-person-lock text-warning fs-5"></i>
                        <div>
                            <div class="fw-semibold">Hak akses berbasis role</div>
                            <div class="text-muted">Permission granular akan diaktifkan pada Sprint 04.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
