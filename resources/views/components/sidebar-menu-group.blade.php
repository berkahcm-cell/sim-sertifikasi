@props([
    'label',
    'items' => [],
    'icon' => null,
    'collapsible' => true,
])

@php
    $hasActive = collect($items)->contains(
        fn (array $item): bool => ! empty($item['active']) && request()->routeIs($item['active']),
    );
@endphp

@if ($collapsible)
    <li class="nav-item sim-sidebar-group {{ $hasActive ? 'menu-open' : '' }}">
        <a href="#" class="nav-link sim-sidebar-group-toggle" aria-expanded="{{ $hasActive ? 'true' : 'false' }}">
            <i class="nav-icon bi {{ $icon ?? 'bi-folder' }}"></i>
            <p>
                {{ $label }}
                <i class="nav-arrow bi bi-chevron-right" aria-hidden="true"></i>
            </p>
        </a>
        <ul class="nav nav-treeview">
            @foreach ($items as $item)
                @php
                    $isActive = ! empty($item['active']) && request()->routeIs($item['active']);
                    $isDisabled = ! empty($item['disabled']);
                @endphp
                <li class="nav-item">
                    <a href="{{ $item['url'] ?? '#' }}"
                       class="nav-link {{ $isActive ? 'active' : '' }} {{ $isDisabled ? 'disabled' : '' }}"
                       @if ($isActive) aria-current="page" @endif
                       @if ($isDisabled) aria-disabled="true" tabindex="-1" title="{{ $item['badge'] ?? 'Dalam Pengembangan' }}" @endif>
                        <i class="nav-icon bi {{ $item['icon'] ?? 'bi-dot' }}"></i>
                        <p>
                            {{ $item['label'] }}
                            @if (! empty($item['badge']))
                                <span class="badge rounded-pill {{ $isDisabled ? 'text-bg-secondary' : 'sim-sidebar-badge' }} ms-auto fw-normal">{{ $item['badge'] }}</span>
                            @endif
                        </p>
                    </a>
                </li>
            @endforeach
        </ul>
    </li>
@else
    <li class="nav-header">{{ $label }}</li>
    @foreach ($items as $item)
        @php
            $isActive = ! empty($item['active']) && request()->routeIs($item['active']);
            $isDisabled = ! empty($item['disabled']);
        @endphp
        <li class="nav-item">
            <a href="{{ $item['url'] ?? '#' }}"
               class="nav-link {{ $isActive ? 'active' : '' }} {{ $isDisabled ? 'disabled' : '' }}"
               @if ($isActive) aria-current="page" @endif
               @if ($isDisabled) aria-disabled="true" tabindex="-1" title="{{ $item['badge'] ?? 'Dalam Pengembangan' }}" @endif>
                <i class="nav-icon bi {{ $item['icon'] ?? 'bi-dot' }}"></i>
                <p>
                    {{ $item['label'] }}
                    @if (! empty($item['badge']))
                        <span class="badge rounded-pill text-bg-secondary ms-auto fw-normal">{{ $item['badge'] }}</span>
                    @endif
                </p>
            </a>
        </li>
    @endforeach
@endif
