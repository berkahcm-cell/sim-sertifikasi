@props([
    'variant' => 'secondary',
])

<span {{ $attributes->merge(['class' => 'badge rounded-pill text-bg-'.$variant]) }}>{{ $slot }}</span>
