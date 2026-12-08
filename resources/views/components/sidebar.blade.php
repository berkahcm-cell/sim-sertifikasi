@php
    $currentUser = auth()->user();
    $menuSections = $currentUser ? app(\App\Support\Rbac\MenuBuilder::class)->for($currentUser) : [];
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
                @foreach ($menuSections as $section)
                    <li class="nav-header">{{ $section['label'] }}</li>
                    @foreach ($section['items'] as $item)
                        @php
                            $isActive = $item['active'] && request()->routeIs($item['active']);
                        @endphp
                        <li class="nav-item">
                            <a href="{{ $item['url'] }}"
                               class="nav-link {{ $isActive ? 'active' : '' }} {{ $item['disabled'] ? 'disabled' : '' }}"
                               @if ($isActive) aria-current="page" @endif
                               @if ($item['disabled']) aria-disabled="true" tabindex="-1" title="Modul berikutnya" @endif>
                                <i class="nav-icon bi {{ $item['icon'] }}"></i>
                                <p>
                                    {{ $item['label'] }}
                                    @if ($item['badge'])
                                        <span class="badge rounded-pill text-bg-secondary ms-auto fw-normal">{{ $item['badge'] }}</span>
                                    @endif
                                </p>
                            </a>
                        </li>
                    @endforeach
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
        <span>Sprint 06 &middot; Manajemen Mitra</span>
    </div>
</aside>
