@props(['status'])

@php
    $participantStatus = $status instanceof \App\Enums\ScheduleApplicantStatus
        ? $status
        : \App\Enums\ScheduleApplicantStatus::tryFrom((string) $status);
@endphp

@if ($participantStatus)
    <span {{ $attributes->merge(['class' => 'badge text-bg-'.$participantStatus->badgeClass()]) }}>
        {{ $participantStatus->label() }}
    </span>
@else
    <span {{ $attributes->merge(['class' => 'badge text-bg-secondary']) }}>{{ $status }}</span>
@endif
