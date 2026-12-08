@props([
    'title' => 'Progres Sertifikasi',
    'subtitle' => null,
    'steps' => [],
])

<div {{ $attributes->merge(['class' => 'card sim-card h-100']) }}>
    <div class="card-header">
        <div>{{ $title }}</div>
        @if ($subtitle)
            <div class="small fw-normal text-muted">{{ $subtitle }}</div>
        @endif
    </div>
    <div class="card-body">
        @if ($steps === [])
            <x-dashboard.empty-state icon="bi-signpost-split" message="Data progres belum tersedia." />
        @else
            <ol class="sim-progress-timeline list-unstyled mb-0">
                @foreach ($steps as $step)
                    @php
                        $status = $step['status'] ?? 'pending';
                        $icon = match ($status) {
                            'done' => 'bi-check-lg',
                            'current' => 'bi-arrow-repeat',
                            default => 'bi-dash-lg',
                        };
                        $variant = match ($status) {
                            'done' => 'success',
                            'current' => 'primary',
                            default => 'secondary',
                        };
                    @endphp
                    <li class="sim-progress-step sim-progress-{{ $status }}">
                        <span class="sim-progress-marker bg-{{ $variant }}-subtle text-{{ $variant }}">
                            <i class="bi {{ $icon }}"></i>
                        </span>
                        <div class="min-w-0 flex-grow-1">
                            <div class="d-flex flex-wrap justify-content-between gap-1">
                                <span class="fw-semibold">{{ $step['label'] ?? '-' }}</span>
                                @if (! empty($step['date']))
                                    <span class="small text-muted">{{ $step['date'] }}</span>
                                @endif
                            </div>
                            <div class="small text-muted">{{ $step['description'] ?? '-' }}</div>
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif
    </div>
</div>
