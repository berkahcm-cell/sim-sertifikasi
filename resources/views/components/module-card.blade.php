@props([
    'item',
])

@php
    $disabled = (bool) ($item['disabled'] ?? false);
    $variant = $disabled ? 'secondary' : 'primary';
    $url = $item['url'] ?? null;
@endphp

@if (! $disabled && $url)
    <a href="{{ $url }}" class="card sim-card sim-module-card h-100 text-decoration-none text-reset">
@else
    <div class="card sim-card sim-module-card h-100 sim-module-card-disabled">
@endif
    <div class="card-body d-flex flex-column gap-2">
        <div class="d-flex align-items-start justify-content-between gap-2">
            <span class="sim-module-card-icon bg-{{ $variant }}-subtle text-{{ $variant }}" aria-hidden="true">
                <i class="bi {{ $item['icon'] ?? 'bi-grid' }}"></i>
            </span>
            <span class="badge rounded-pill {{ $disabled ? 'text-bg-secondary' : 'text-bg-success-subtle text-success-emphasis border border-success-subtle' }}">
                {{ $item['status_label'] ?? ($disabled ? 'Dalam Pengembangan' : 'Aktif') }}
            </span>
        </div>
        <div>
            <h3 class="h6 fw-bold mb-1">{{ $item['label'] ?? '-' }}</h3>
            <p class="small text-muted mb-0">{{ $item['description'] ?? '' }}</p>
        </div>
        @if (! $disabled && $url)
            <div class="mt-auto small fw-semibold text-sim-primary pt-1">
                Buka <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
            </div>
        @endif
    </div>
@if (! $disabled && $url)
    </a>
@else
    </div>
@endif
