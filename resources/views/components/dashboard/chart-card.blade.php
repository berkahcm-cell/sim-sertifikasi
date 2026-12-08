@props([
    'title',
    'type' => 'line',
    'labels' => [],
    'datasets' => [],
    'subtitle' => null,
    'height' => 280,
    'empty' => false,
    'emptyMessage' => 'Data belum tersedia untuk periode ini.',
])

@php
    $canvasId = 'dashboard-chart-'.str_replace('-', '', (string) \Illuminate\Support\Str::uuid());
    $labelsJson = json_encode($labels, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG);
    $datasetsJson = json_encode($datasets, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG);
@endphp

@once
    @push('scripts')
        @vite('resources/js/dashboard-charts.js')
    @endpush
@endonce

<div {{ $attributes->merge(['class' => 'card sim-card h-100']) }}>
    <div class="card-header d-flex justify-content-between align-items-start gap-2">
        <div>
            <div>{{ $title }}</div>
            @if ($subtitle)
                <div class="small fw-normal text-muted">{{ $subtitle }}</div>
            @endif
        </div>
        <i class="bi bi-bar-chart-line text-muted" aria-hidden="true"></i>
    </div>
    <div class="card-body">
        @if ($empty || $labels === [])
            <x-dashboard.empty-state icon="bi-bar-chart" :message="$emptyMessage" />
        @else
            <div class="sim-chart-wrap" style="min-height: {{ $height }}px;">
                <canvas
                    id="{{ $canvasId }}"
                    height="{{ $height }}"
                    data-dashboard-chart
                    data-chart-type="{{ $type }}"
                    data-chart-labels="{{ $labelsJson }}"
                    data-chart-datasets="{{ $datasetsJson }}"
                    role="img"
                    aria-label="{{ $title }}"
                ></canvas>
            </div>
        @endif
    </div>
</div>
