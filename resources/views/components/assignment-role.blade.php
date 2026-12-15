@props(['role'])

@php
    $assignmentRole = $role instanceof \App\Enums\AssessorAssignmentRole
        ? $role
        : \App\Enums\AssessorAssignmentRole::tryFrom((string) $role);
@endphp

@if ($assignmentRole)
    <span {{ $attributes->merge(['class' => 'badge text-bg-'.$assignmentRole->badgeClass()]) }}>
        {{ $assignmentRole->label() }}
    </span>
@else
    <span {{ $attributes->merge(['class' => 'badge text-bg-secondary']) }}>{{ $role }}</span>
@endif
