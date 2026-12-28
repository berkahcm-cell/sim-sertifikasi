@php
    $isValid = (bool) ($result['is_valid'] ?? false);
    $portalStatus = (string) ($result['portal_status'] ?? ($result['effective_status_label'] ?? '-'));
    $badge = (string) ($result['portal_badge'] ?? 'secondary');
@endphp

<div class="portal-card overflow-hidden">
    <div class="p-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <div class="small text-muted">Hasil Verifikasi Sertifikat</div>
            <div class="fw-bold font-monospace">{{ $result['certificate_number'] ?? '-' }}</div>
        </div>
        <span class="badge fs-6 text-bg-{{ $badge }}">{{ $portalStatus }}</span>
    </div>
    <div class="p-4">
        <div class="alert alert-{{ $isValid ? 'success' : 'danger' }} small mb-3">
            <i class="bi {{ $isValid ? 'bi-check-circle-fill' : 'bi-exclamation-octagon-fill' }} me-1"></i>
            @if ($isValid)
                Sertifikat ini <strong>valid / aktif</strong> dan tercatat pada sistem LSP.
            @else
                Sertifikat ini <strong>tidak valid</strong> untuk digunakan saat ini. Status: <strong>{{ $portalStatus }}</strong>.
            @endif
        </div>

        <div class="row g-3 small">
            <div class="col-md-6">
                <div class="text-muted">Nomor Sertifikat</div>
                <div class="fw-semibold font-monospace">{{ $result['certificate_number'] ?? '-' }}</div>
            </div>
            <div class="col-md-6">
                <div class="text-muted">Nama Pemegang Sertifikat</div>
                <div class="fw-semibold">{{ $result['holder_name'] ?? '***' }}</div>
                <div class="text-muted" style="font-size:.72rem;">Ditampilkan sesuai kebijakan privasi (disamarkan).</div>
            </div>
            <div class="col-md-6">
                <div class="text-muted">Skema Sertifikasi</div>
                <div class="fw-semibold">{{ $result['scheme_name'] ?? '-' }}</div>
                <div class="text-muted font-monospace">{{ $result['scheme_code'] ?? '-' }}</div>
            </div>
            <div class="col-md-6">
                <div class="text-muted">Lembaga Penerbit</div>
                <div class="fw-semibold">{{ $result['issuer_name'] ?? '-' }}</div>
            </div>
            <div class="col-md-6">
                <div class="text-muted">Tanggal Terbit</div>
                <div class="fw-semibold">{{ $result['issued_at'] ?? '-' }}</div>
            </div>
            <div class="col-md-6">
                <div class="text-muted">Masa Berlaku</div>
                <div class="fw-semibold">{{ $result['valid_from'] ?? '-' }} s.d. {{ $result['valid_until'] ?? '-' }}</div>
            </div>
            <div class="col-md-6">
                <div class="text-muted">Status Efektif</div>
                <div class="fw-semibold">{{ $portalStatus }}</div>
            </div>
        </div>

        @if (! empty($result['notice']))
            <div class="alert alert-light border small mb-0 mt-3">
                <i class="bi bi-info-circle me-1"></i> {{ $result['notice'] }}
            </div>
        @endif

        <div class="text-muted mt-3" style="font-size:.75rem;">
            Diverifikasi pada {{ $result['verified_at'] ?? '-' }}.
            Halaman ini tidak menampilkan NIK, alamat, kontak, atau data pribadi/internal lainnya.
            QR Code pada sertifikat adalah tautan verifikasi resmi, bukan tanda tangan digital.
        </div>
    </div>
</div>
