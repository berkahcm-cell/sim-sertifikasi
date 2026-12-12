@props(['status'])

@php
    $value = $status instanceof \App\Enums\RegistrationStatus ? $status : \App\Enums\RegistrationStatus::tryFrom((string) $status);
@endphp

@if ($value)
    <span class="badge rounded-pill text-bg-{{ $value->badgeClass() }}">{{ $value->label() }}</span>
@else
    <span class="badge rounded-pill text-bg-secondary">Tidak Diketahui</span>
@endif
