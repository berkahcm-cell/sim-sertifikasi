@extends('layouts.app')

@section('title', 'Profil Saya')

@section('page-header')
    <x-page-header title="Profil Saya" subtitle="Informasi akun dan keamanan Anda.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Profil Saya'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('profile.edit') }}" class="btn btn-primary"><i class="bi bi-pencil-square me-1"></i> Ubah Profil</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card sim-card h-100">
                <div class="card-body text-center">
                    <div class="mb-3">
                        <x-user-avatar :user="$user" size="6rem" />
                    </div>
                    <h2 class="h5 fw-bold mb-1">{{ $user->name }}</h2>
                    <div class="text-muted small mb-2">{{ $user->position ?: $user->roleLabel() }}</div>
                    <span class="badge sim-badge-soft rounded-pill">{{ $user->roleLabel() }}</span>

                    <hr>

                    <div class="text-start small">
                        <div class="py-2 border-bottom">
                            <div class="text-muted">Email</div>
                            <div class="fw-semibold text-break">{{ $user->email }}</div>
                            @if (! $user->email_verified_at)
                                <span class="badge text-bg-warning mt-1">Belum terverifikasi</span>
                            @endif
                        </div>
                        <div class="py-2 border-bottom">
                            <div class="text-muted">Username</div>
                            <div class="fw-semibold">{{ $user->username ?: '—' }}</div>
                        </div>
                        <div class="py-2 border-bottom">
                            <div class="text-muted">Telepon</div>
                            <div class="fw-semibold">{{ $user->phone ?: '—' }}</div>
                        </div>
                        <div class="py-2 border-bottom">
                            <div class="text-muted">Mitra</div>
                            <div class="fw-semibold">{{ $user->mitra?->name ?? '—' }}</div>
                        </div>
                        <div class="py-2">
                            <div class="text-muted">TUK</div>
                            <div class="fw-semibold">{{ $user->tuk?->name ?? '—' }}</div>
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
                            <div class="text-muted">Status akun</div>
                            <div class="fw-semibold">
                                <span class="badge rounded-pill text-bg-{{ $user->is_active ? 'success' : 'secondary' }}">
                                    {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted">Terakhir login</div>
                            <div class="fw-semibold">
                                {{ $user->last_login_at ? $user->last_login_at->translatedFormat('d F Y, H:i') : 'Belum pernah' }}
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted">Akun dibuat</div>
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
                    <span>Keamanan Akun</span>
                    <a href="{{ route('profile.edit') }}#password" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-key me-1"></i> Ubah Password
                    </a>
                </div>
                <div class="card-body">
                    <p class="small text-muted mb-2">
                        Gunakan password yang kuat dan unik. Jangan bagikan password Anda kepada siapa pun.
                    </p>
                    <p class="small text-muted mb-0">
                        Terakhir diperbarui: {{ $user->updated_at?->translatedFormat('d F Y, H:i') }}
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
