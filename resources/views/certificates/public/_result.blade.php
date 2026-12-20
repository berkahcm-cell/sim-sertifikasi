@php
    $isValid = (bool) ($result['is_valid'] ?? false);
    $status = (string) ($result['effective_status'] ?? '');
    $statusLabel = (string) ($result['effective_status_label'] ?? '-');
    $badgeClass = match ($status) {
        'issued', 'active' => 'success',
        'suspended', 'expired' => 'warning',
        'revoked', 'replaced' => 'danger',
        default => 'secondary',
    };
@endphp

<div class="card shadow-sm">
    <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Hasil Verifikasi</span>
        <span class="badge text-bg-{{ $badgeClass }}">{{ $statusLabel }}</span>
    </div>
    <div class="card-body">
        <div class="alert alert-{{ $isValid ? 'success' : 'danger' }} small mb-3">
            <i class="bi {{ $isValid ? 'bi-check-circle-fill' : 'bi-exclamation-octagon-fill' }} me-1"></i>
            @if ($isValid)
                Sertifikat ini <strong>valid</strong> dan berstatus {{ $statusLabel }}.
            @else
                Sertifikat ini <strong>tidak valid</strong> untuk digunakan saat ini (status: {{ $statusLabel }}).
            @endif
        </div>

        <div class="row g-3 small">
            <div class="col-md-6">
                <div class="text-muted">Nomor Sertifikat</div>
                <div class="fw-semibold font-monospace">{{ $result['certificate_number'] ?? '-' }}</div>
            </div>
            <div class="col-md-6">
                <div class="text-muted">Pemegang Sertifikat</div>
                <div class="fw-semibold">{{ $result['holder_name'] ?? '***' }}</div>
            </div>
            <div class="col-md-6">
                <div class="text-muted">Skema</div>
                <div class="fw-semibold">{{ $result['scheme_name'] ?? '-' }}</div>
                <div class="text-muted">{{ $result['scheme_code'] ?? '-' }}</div>
            </div>
            <div class="col-md-6">
                <div class="text-muted">Status Efektif</div>
                <div class="fw-semibold">{{ $statusLabel }}</div>
            </div>
            <div class="col-md-6">
                <div class="text-muted">Tanggal Terbit</div>
                <div class="fw-semibold">{{ $result['issued_at'] ?? '-' }}</div>
            </div>
            <div class="col-md-6">
                <div class="text-muted">Masa Berlaku</div>
                <div class="fw-semibold">{{ $result['valid_from'] ?? '-' }} s.d. {{ $result['valid_until'] ?? '-' }}</div>
            </div>
        </div>

        @if (! empty($result['notice']))
            <div class="alert alert-light border small mb-0 mt-3">
                <i class="bi bi-info-circle me-1"></i> {{ $result['notice'] }}
            </div>
        @endif

        <div class="text-muted mt-3" style="font-size: .75rem;">
            Diverifikasi pada {{ $result['verified_at'] ?? '-' }}.
            Halaman ini tidak menampilkan NIK, alamat, kontak, atau data internal lainnya.
        </div>
    </div>
</div>
