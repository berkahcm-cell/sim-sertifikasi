@props([
    'title' => 'Aktivitas Terbaru',
    'items' => [],
    'empty' => null,
    'emptyMessage' => 'Belum ada aktivitas yang tercatat.',
])

@php
    $isEmpty = $empty ?? $items === [];
@endphp

<div {{ $attributes->merge(['class' => 'card sim-card h-100 sim-dashboard-activity']) }}>
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>{{ $title }}</span>
        <i class="bi bi-clock-history text-muted" aria-hidden="true"></i>
    </div>
    <div class="card-body p-0">
        @if ($isEmpty)
            <div class="p-3">
                <x-dashboard.empty-state icon="bi-clock-history" :message="$emptyMessage" />
            </div>
        @else
            <div class="list-group list-group-flush">
                @foreach ($items as $item)
                    <div class="list-group-item d-flex gap-3 py-3">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-{{ $item['variant'] ?? 'primary' }}-subtle text-{{ $item['variant'] ?? 'primary' }} flex-shrink-0" style="width: 2rem; height: 2rem;" aria-hidden="true">
                            <i class="bi {{ $item['icon'] ?? 'bi-activity' }}"></i>
                        </span>
                        <div class="min-w-0 flex-grow-1">
                            <div class="fw-semibold small">{{ $item['title'] ?? '-' }}</div>
                            <div class="small text-muted text-break">{{ $item['description'] ?? '-' }}</div>
                        </div>
                        <div class="small text-muted text-nowrap">{{ $item['time'] ?? '' }}</div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
