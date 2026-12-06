@props([
    'label',
    'column',
])

@php
    $currentSort = request('sort', 'name');
    $currentDirection = request('direction', 'asc');
    $nextDirection = ($currentSort === $column && $currentDirection === 'asc') ? 'desc' : 'asc';
    $icon = 'bi-arrow-down-up text-muted opacity-50';

    if ($currentSort === $column) {
        $icon = $currentDirection === 'asc' ? 'bi-sort-alpha-down text-primary' : 'bi-sort-alpha-up text-primary';
    }

    $url = request()->fullUrlWithQuery(['sort' => $column, 'direction' => $nextDirection]);
@endphp

<th {{ $attributes->merge(['scope' => 'col']) }}>
    <a href="{{ $url }}" class="text-decoration-none text-body d-inline-flex align-items-center gap-1">
        {{ $label }}
        <i class="bi {{ $icon }} small" aria-hidden="true"></i>
    </a>
</th>
