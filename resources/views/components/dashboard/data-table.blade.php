@props([
    'title',
    'columns' => [],
    'rows' => [],
    'empty' => null,
    'emptyMessage' => 'Data belum tersedia.',
    'subtitle' => null,
])

@php
    $isEmpty = $empty ?? $rows === [];
@endphp

<div {{ $attributes->merge(['class' => 'card sim-card h-100']) }}>
    <div class="card-header d-flex justify-content-between align-items-center gap-2">
        <div>
            <div>{{ $title }}</div>
            @if ($subtitle)
                <div class="small fw-normal text-muted">{{ $subtitle }}</div>
            @endif
        </div>
        @if (! $isEmpty)
            <span class="badge rounded-pill text-bg-light">{{ count($rows) }} baris</span>
        @endif
    </div>
    <div class="card-body p-0">
        @if ($isEmpty)
            <div class="p-3">
                <x-dashboard.empty-state icon="bi-inbox" :message="$emptyMessage" />
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-sm table-hover sim-table align-middle mb-0">
                    <thead>
                        <tr>
                            @foreach ($columns as $label)
                                <th scope="col">{{ $label }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr>
                                @foreach (array_keys($columns) as $key)
                                    @php($cell = $row[$key] ?? '-')
                                    <td>
                                        @if (is_array($cell))
                                            <x-dashboard.status-badge :variant="$cell['variant'] ?? 'secondary'">
                                                {{ $cell['text'] ?? '-' }}
                                            </x-dashboard.status-badge>
                                        @else
                                            {{ $cell }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
