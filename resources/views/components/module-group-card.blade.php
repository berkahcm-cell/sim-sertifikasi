@props([
    'group',
])

@php
    $variant = $group['variant'] ?? 'primary';
    $url = $group['url'] ?? null;
    $count = (int) ($group['submodule_count'] ?? count($group['items'] ?? []));
@endphp

@if ($url)
    <a href="{{ $url }}" class="card sim-card sim-module-group-card h-100 text-decoration-none text-reset">
@else
    <div class="card sim-card sim-module-group-card h-100 sim-module-group-disabled">
@endif
    <div class="card-body d-flex flex-column gap-3">
        <div class="d-flex align-items-start justify-content-between gap-2">
            <span class="sim-module-group-icon bg-{{ $variant }}-subtle text-{{ $variant }}" aria-hidden="true">
                <i class="bi {{ $group['icon'] ?? 'bi-grid' }}"></i>
            </span>
            <span class="badge rounded-pill sim-badge-soft">{{ $count }} submodul</span>
        </div>
        <div>
            <h2 class="h6 fw-bold mb-1">{{ $group['label'] }}</h2>
            <p class="small text-muted mb-0">{{ $group['description'] ?? '' }}</p>
        </div>
        <div class="mt-auto d-flex flex-wrap align-items-center justify-content-between gap-2 pt-1">
            @if (! empty($group['badge']))
                <span class="badge rounded-pill text-bg-warning-subtle text-warning-emphasis border border-warning-subtle">{{ $group['badge'] }}</span>
            @else
                <span></span>
            @endif
            @if ($url)
                <span class="small fw-semibold text-sim-primary">
                    Buka modul <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                </span>
            @endif
        </div>
    </div>
@if ($url)
    </a>
@else
    </div>
@endif
