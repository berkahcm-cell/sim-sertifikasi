@props([
    'icon' => 'bi-inbox',
    'title' => 'Data belum tersedia',
    'message' => null,
])

<div {{ $attributes->merge(['class' => 'sim-empty-state text-center py-4']) }}>
    <span class="sim-empty-icon bg-light text-muted mb-2">
        <i class="bi {{ $icon }}"></i>
    </span>
    <div class="fw-semibold">{{ $title }}</div>
    @if ($message)
        <div class="small text-muted">{{ $message }}</div>
    @endif
</div>
