@props(['status'])

@php
    $value = $status instanceof \App\Enums\CompetencyUnitStatus
        ? $status
        : \App\Enums\CompetencyUnitStatus::tryFrom((string) $status);
@endphp

@if ($value)
    <span class="badge rounded-pill text-bg-{{ $value->badgeClass() }}">{{ $value->label() }}</span>
@else
    <span class="badge rounded-pill text-bg-secondary">Tidak Diketahui</span>
@endif
