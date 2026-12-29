@props([
    'label',
    'value',
    'icon' => 'bi-bar-chart',
    'variant' => 'primary',
    'hint' => null,
    'url' => null,
])

@php
    $tag = $url ? 'a' : 'div';
@endphp

<{{ $tag }}
    @if ($url) href="{{ $url }}" @endif
    {{ $attributes->merge(['class' => 'card sim-stat-card sim-module-stat-card text-decoration-none text-reset h-100']) }}
>
    <div class="card-body d-flex align-items-start gap-3">
        <span class="sim-stat-icon bg-{{ $variant }}-subtle text-{{ $variant }} flex-shrink-0" aria-hidden="true">
            <i class="bi {{ $icon }}"></i>
        </span>
        <div class="min-w-0">
            <div class="sim-stat-label">{{ $label }}</div>
            <div class="sim-stat-value text-{{ $variant }}">{{ $value }}</div>
            @if ($hint)
                <div class="small text-muted mt-1">{{ $hint }}</div>
            @endif
        </div>
    </div>
</{{ $tag }}>
