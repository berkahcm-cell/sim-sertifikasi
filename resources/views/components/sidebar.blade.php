@php
    $currentUser = auth()->user();
    $menuSections = $currentUser ? app(\App\Support\Rbac\MenuBuilder::class)->for($currentUser) : [];
    $brandIdentity = app(\App\Modules\ApplicationSettings\Services\ApplicationSettingsService::class)->identity();
    $brandLogo = $brandIdentity['logo_url'] ?? null;
@endphp

<aside class="app-sidebar shadow" data-bs-theme="dark">
    <div class="sidebar-brand">
        <a href="{{ route('dashboard') }}" class="brand-link d-flex align-items-center">
            @if ($brandLogo)
                <img src="{{ $brandLogo }}" alt="Logo {{ $brandIdentity['lsp_name'] }}" class="brand-image bg-white p-1 shadow-sm" style="width: 2.25rem; height: 2.25rem; object-fit: contain; opacity: 1;">
            @else
                <span class="brand-image d-inline-flex align-items-center justify-content-center rounded-3 bg-white text-primary shadow-sm" style="width: 2.25rem; height: 2.25rem;" aria-hidden="true">
                    <i class="bi bi-patch-check-fill"></i>
                </span>
            @endif
            <span class="brand-text ms-2 text-truncate" title="{{ $brandIdentity['app_name'] }}">{{ $brandIdentity['app_name'] }}</span>
        </a>
    </div>

    <div class="sidebar-wrapper">
        <nav class="mt-2" id="navigation" aria-label="Navigasi utama">
            <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" data-accordion="false">
                @foreach ($menuSections as $section)
                    <x-sidebar-menu-group
                        :label="$section['label']"
                        :items="$section['items']"
                        :icon="$section['icon'] ?? null"
                        :collapsible="! empty($section['slug']) && $section['slug'] !== 'menu-utama'"
                    />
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
        <span>{{ $brandIdentity['lsp_name'] }}</span>
    </div>
</aside>
