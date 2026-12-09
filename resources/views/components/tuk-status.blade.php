@props(['status'])

@php
    $value = $status instanceof \App\Enums\TukStatus ? $status : \App\Enums\TukStatus::tryFrom((string) $status);
@endphp

@if ($value)
    <span class="badge rounded-pill text-bg-{{ $value->badgeClass() }}">{{ $value->label() }}</span>
@else
    <span class="badge rounded-pill text-bg-secondary">Tidak Diketahui</span>
@endif
