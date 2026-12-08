@props([
    'label',
    'icon' => 'bi-arrow-right',
    'url' => null,
    'disabled' => false,
    'permission' => null,
])

@if ($permission === null || auth()->user()?->can($permission))
    @if ($disabled || ! $url)
        <span class="sim-quick-action sim-quick-action-disabled" aria-disabled="true" title="Modul belum tersedia">
            <span class="sim-quick-action-icon"><i class="bi {{ $icon }}"></i></span>
            <span class="min-w-0">
                <span class="d-block fw-semibold text-truncate">{{ $label }}</span>
                <span class="small text-muted">Modul berikutnya</span>
            </span>
        </span>
    @else
        <a href="{{ $url }}" class="sim-quick-action">
            <span class="sim-quick-action-icon"><i class="bi {{ $icon }}"></i></span>
            <span class="min-w-0">
                <span class="d-block fw-semibold text-truncate">{{ $label }}</span>
                <span class="small text-muted">Buka menu</span>
            </span>
        </a>
    @endif
@endif
