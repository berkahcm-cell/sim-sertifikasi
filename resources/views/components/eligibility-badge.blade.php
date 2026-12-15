@props(['report'])

@if ($report)
    <span {{ $attributes->merge(['class' => 'badge text-bg-'.$report->badgeClass()]) }}>
        {{ $report->label() }}
    </span>
@endif
