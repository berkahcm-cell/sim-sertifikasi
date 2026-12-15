@props(['status'])

@php
    $scheduleStatus = $status instanceof \App\Enums\ScheduleStatus
        ? $status
        : \App\Enums\ScheduleStatus::tryFrom((string) $status);
@endphp

@if ($scheduleStatus)
    <span {{ $attributes->merge(['class' => 'badge text-bg-'.$scheduleStatus->badgeClass()]) }}>
        {{ $scheduleStatus->label() }}
    </span>
@else
    <span {{ $attributes->merge(['class' => 'badge text-bg-secondary']) }}>{{ $status }}</span>
@endif
