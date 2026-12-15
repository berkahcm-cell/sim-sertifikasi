@props(['status'])

@php
    $assignmentStatus = $status instanceof \App\Enums\AssessorAssignmentStatus
        ? $status
        : \App\Enums\AssessorAssignmentStatus::tryFrom((string) $status);
@endphp

@if ($assignmentStatus)
    <span {{ $attributes->merge(['class' => 'badge text-bg-'.$assignmentStatus->badgeClass()]) }}>
        {{ $assignmentStatus->label() }}
    </span>
@else
    <span {{ $attributes->merge(['class' => 'badge text-bg-secondary']) }}>{{ $status }}</span>
@endif
