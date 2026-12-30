@php
    $statusBadge = [
        'completed' => 'success',
        'active' => 'primary',
        'attention' => 'warning',
        'cancelled' => 'danger',
        'pending' => 'secondary',
    ];
    $statusIcon = [
        'completed' => 'check2-circle',
        'active' => 'arrow-right-circle',
        'attention' => 'exclamation-triangle',
        'cancelled' => 'x-circle',
        'pending' => 'circle',
    ];
    $progressShowUrl = $progressShowUrl ?? null;
@endphp

<div class="card sim-card h-100">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-semibold"><i class="bi bi-signpost-split me-1"></i> Progress Sertifikasi</span>
        <span class="badge text-bg-primary">{{ $progress['percent'] }}%</span>
    </div>
    <div class="card-body">
        <div class="d-flex justify-content-between small mb-1">
            <span class="text-muted">{{ $progress['completed'] }} dari {{ $progress['total'] }} tahap selesai</span>
            <span class="fw-semibold">Tahap berjalan: {{ $progress['current_step'] }}</span>
        </div>
        <div class="progress mb-3" role="progressbar" aria-label="Progress sertifikasi" aria-valuenow="{{ $progress['percent'] }}" aria-valuemin="0" aria-valuemax="100" style="height: .6rem;">
            <div class="progress-bar" style="width: {{ $progress['percent'] }}%"></div>
        </div>

        <ul class="list-group list-group-flush">
            @foreach ($progress['items'] as $item)
                <li class="list-group-item px-0 py-2 d-flex gap-2 small">
                    <i class="bi bi-{{ $statusIcon[$item['status']] ?? 'circle' }} text-{{ $statusBadge[$item['status']] ?? 'secondary' }} mt-1"></i>
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <span class="fw-semibold">{{ $item['label'] }}</span>
                            <span class="badge text-bg-{{ $statusBadge[$item['status']] ?? 'secondary' }}">{{ $item['status_label'] }}</span>
                        </div>
                        <div class="text-muted">{{ $item['detail'] }}</div>
                        @if ($item['at'])
                            <div class="text-muted">{{ $item['at'] }}</div>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>

        <div class="alert alert-light border small mt-3 mb-0">
            <i class="bi bi-info-circle me-1"></i>
            Progress dihitung dari data aktual modul terkait. Status APL-02 dan rekomendasi asesor bukan keputusan kompetensi final.
        </div>

        @if ($progressShowUrl)
            <div class="mt-3">
                <a href="{{ $progressShowUrl }}" class="btn btn-outline-primary btn-sm w-100">
                    <i class="bi bi-list-steps me-1"></i> Lihat Detail Progress
                </a>
            </div>
        @endif
    </div>
</div>
