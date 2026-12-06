@php
    $currentUser = auth()->user();
@endphp

<aside class="app-sidebar shadow" data-bs-theme="dark">
    <div class="sidebar-brand">
        <a href="{{ route('dashboard') }}" class="brand-link d-flex align-items-center">
            <span class="brand-image d-inline-flex align-items-center justify-content-center rounded-3 bg-white text-primary shadow-sm" style="width: 2rem; height: 2rem;" aria-hidden="true">
                <i class="bi bi-patch-check-fill"></i>
            </span>
            <span class="brand-text ms-2">SIM-SERTI</span>
        </a>
    </div>

    <div class="sidebar-wrapper">
        <nav class="mt-2" id="navigation" aria-label="Navigasi utama">
            <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" data-accordion="false">
                <li class="nav-header">MENU UTAMA</li>
                <li class="nav-item">
                    <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                        <i class="nav-icon bi bi-speedometer2"></i>
                        <p>Dashboard</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('profile.show') }}" class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}" @if (request()->routeIs('profile.*')) aria-current="page" @endif>
                        <i class="nav-icon bi bi-person-circle"></i>
                        <p>Profil Saya</p>
                    </a>
                </li>
                @if ($currentUser?->canManageUsers())
                    <li class="nav-item">
                        <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" @if (request()->routeIs('users.*')) aria-current="page" @endif>
                            <i class="nav-icon bi bi-people"></i>
                            <p>Manajemen Pengguna</p>
                        </a>
                    </li>
                @endif

                <li class="nav-header">MODUL APLIKASI</li>
                @foreach (config('sim_serti.modules') as $module)
                    @continue ($module['directory'] === 'UserManagement')
                    <li class="nav-item">
                        <a href="#" class="nav-link disabled" aria-disabled="true" tabindex="-1" title="Tersedia pada Sprint {{ $module['sprint'] }}">
                            <i class="nav-icon bi {{ $module['icon'] }}"></i>
                            <p>
                                {{ $module['name'] }}
                                <span class="badge rounded-pill text-bg-secondary ms-auto fw-normal">S{{ Str::before($module['sprint'], ' ') }}</span>
                            </p>
                        </a>
                    </li>
                @endforeach

                <li class="nav-header">SISTEM</li>
                <li class="nav-item">
                    <a href="{{ route('health') }}" target="_blank" rel="noopener" class="nav-link">
                        <i class="nav-icon bi bi-heart-pulse"></i>
                        <p>Health Check</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('home') }}" class="nav-link">
                        <i class="nav-icon bi bi-box-arrow-up-right"></i>
                        <p>Beranda Publik</p>
                    </a>
                </li>
            </ul>
        </nav>
    </div>

    <div class="sidebar-footer border-top border-light border-opacity-10 px-3 py-2 small text-white-50">
        <span class="d-block">v{{ config('sim_serti.version') }}</span>
        <span>Sprint 03 &middot; Autentikasi</span>
    </div>
</aside>
