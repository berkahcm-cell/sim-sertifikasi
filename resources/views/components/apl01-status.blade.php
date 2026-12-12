@props(['status'])

@php
    $value = $status instanceof \App\Enums\FormStatus
        ? $status
        : (\is_string($status) ? \App\Enums\FormStatus::tryFrom($status) : null);
@endphp

@if ($value)
    <span class="badge text-bg-{{ $value->badgeClass() }}">{{ $value->label() }}</span>
@else
    <span class="badge text-bg-secondary">Belum diisi</span>
@endif
