@extends('layouts.public')

@section('title', 'Cek Sertifikat')

@section('content')
    <section class="portal-hero py-5">
        <div class="container py-2">
            <h1 class="h2 fw-bold mb-2">Cek Sertifikat</h1>
            <p class="mb-0 opacity-75">Verifikasi keabsahan sertifikat melalui nomor sertifikat atau pemindaian QR Code.</p>
        </div>
    </section>

    <section class="py-4 py-lg-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <div class="row g-4">
                        <div class="col-lg-7">
                            <div class="portal-card p-4">
                                <h2 class="h6 fw-bold mb-3"><i class="bi bi-keyboard me-1 text-primary"></i> Verifikasi Manual</h2>
                                <form method="GET" action="{{ route('public.certificates.index') }}" class="row g-2 align-items-end">
                                    <div class="col-12 col-sm-8">
                                        <label for="number" class="form-label small fw-semibold">Nomor Sertifikat</label>
                                        <input id="number" type="text" name="number" class="form-control" maxlength="120"
                                               value="{{ $number }}" placeholder="mis. KOMSINDO/SKEMA/2026/000001" autocomplete="off" required>
                                    </div>
                                    <div class="col-12 col-sm-4">
                                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-shield-check me-1"></i> Verifikasi</button>
                                    </div>
                                </form>
                                <p class="small text-muted mt-3 mb-0">
                                    Masukkan nomor sertifikat persis seperti yang tercantum pada dokumen sertifikat.
                                    Permintaan dibatasi laju (rate limit) untuk melindungi data dan mencegah penyalahgunaan.
                                </p>
                            </div>
                        </div>
                        <div class="col-lg-5">
                            <div class="portal-card p-4 h-100">
                                <h2 class="h6 fw-bold mb-3"><i class="bi bi-qr-code-scan me-1 text-primary"></i> Pindai QR Code</h2>
                                <div id="qrScannerArea" data-show-url-template="{{ route('public.certificates.show', ['token' => '__TOKEN__']) }}">
                                    <div class="d-grid gap-2">
                                        <button type="button" id="qrStartButton" class="btn btn-outline-primary btn-sm">
                                            <i class="bi bi-camera me-1"></i> Mulai Kamera
                                        </button>
                                        <button type="button" id="qrStopButton" class="btn btn-outline-secondary btn-sm d-none">
                                            <i class="bi bi-stop-circle me-1"></i> Hentikan Kamera
                                        </button>
                                    </div>
                                    <div class="mt-3 d-none" id="qrVideoWrapper">
                                        <video id="qrVideo" class="w-100 rounded-3 border bg-dark" playsinline muted style="max-height:240px;object-fit:cover;"></video>
                                        <div class="small text-muted mt-1" id="qrCameraStatus">Arahkan kamera ke QR Code pada sertifikat.</div>
                                    </div>
                                    <div class="mt-3">
                                        <label for="qrTokenInput" class="form-label small fw-semibold">Atau tempel tautan / token QR</label>
                                        <div class="input-group input-group-sm">
                                            <input type="text" id="qrTokenInput" class="form-control" maxlength="500" placeholder="https://.../cek-sertifikat/TOKEN">
                                            <button type="button" id="qrTokenGo" class="btn btn-outline-primary">Buka</button>
                                        </div>
                                    </div>
                                    <div id="qrScannerMessage" class="small mt-3 text-muted">
                                        Pemindaian memerlukan kamera perangkat dan browser yang mendukung BarcodeDetector.
                                        Anda tetap dapat memasukkan nomor sertifikat secara manual.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4">
                        @if ($searched && $result)
                            @include('public-portal.certificates._result', ['result' => $result])
                        @elseif ($searched)
                            <div class="portal-card p-4 border-danger-subtle">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div>
                                        <div class="fw-semibold text-danger"><i class="bi bi-x-octagon me-1"></i>Sertifikat Tidak Ditemukan</div>
                                        <div class="small text-muted">Nomor <span class="font-monospace">{{ $number }}</span> tidak tercatat pada sistem LSP.</div>
                                    </div>
                                    <span class="badge text-bg-secondary fs-6">Tidak ditemukan</span>
                                </div>
                                <div class="small text-muted mt-2">Pastikan penulisan nomor sertifikat sudah benar, termasuk huruf, angka, dan tanda pemisah.</div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const area = document.getElementById('qrScannerArea');
    if (!area) return;

    const showTemplate = area.dataset.showUrlTemplate;
    const startBtn = document.getElementById('qrStartButton');
    const stopBtn = document.getElementById('qrStopButton');
    const wrapper = document.getElementById('qrVideoWrapper');
    const video = document.getElementById('qrVideo');
    const status = document.getElementById('qrCameraStatus');
    const message = document.getElementById('qrScannerMessage');
    const tokenInput = document.getElementById('qrTokenInput');
    const tokenGo = document.getElementById('qrTokenGo');

    let stream = null;
    let detector = null;
    let scanning = false;

    function extractToken(rawValue) {
        const value = String(rawValue || '').trim();
        if (!value) return null;
        const tokenMatch = value.match(/\/(?:cek-sertifikat|verify)\/([A-Za-z0-9_-]{16,100})/);
        if (tokenMatch) return tokenMatch[1];
        if (/^[A-Za-z0-9_-]{16,100}$/.test(value)) return value;
        return null;
    }

    function openToken(rawValue) {
        const token = extractToken(rawValue);
        if (!token) {
            message.textContent = 'QR atau tautan tidak dikenali. Gunakan tautan verifikasi resmi dari LSP.';
            message.className = 'small mt-3 text-danger';
            return;
        }
        window.location.href = showTemplate.replace('__TOKEN__', encodeURIComponent(token));
    }

    tokenGo.addEventListener('click', () => openToken(tokenInput.value));
    tokenInput.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            openToken(tokenInput.value);
        }
    });

    function stopCamera() {
        scanning = false;
        if (stream) {
            stream.getTracks().forEach((track) => track.stop());
            stream = null;
        }
        stopBtn.classList.add('d-none');
        startBtn.classList.remove('d-none');
        wrapper.classList.add('d-none');
    }

    async function scanLoop() {
        if (!scanning || !detector || !video) return;
        try {
            const codes = await detector.detect(video);
            if (codes && codes.length > 0) {
                const raw = codes[0].rawValue || '';
                stopCamera();
                openToken(raw);
                return;
            }
        } catch (error) {
            // lanjutkan pemindaian berikutnya
        }
        if (scanning) {
            window.requestAnimationFrame(scanLoop);
        }
    }

    startBtn.addEventListener('click', async () => {
        if (!('BarcodeDetector' in window)) {
            message.textContent = 'Browser ini belum mendukung pemindaian QR via kamera. Silakan gunakan input nomor sertifikat atau tempel tautan QR.';
            message.className = 'small mt-3 text-warning-emphasis';
            return;
        }
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            message.textContent = 'Akses kamera tidak tersedia pada perangkat/browser ini.';
            message.className = 'small mt-3 text-danger';
            return;
        }

        try {
            detector = new window.BarcodeDetector({ formats: ['qr_code'] });
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
            video.srcObject = stream;
            await video.play();
            wrapper.classList.remove('d-none');
            startBtn.classList.add('d-none');
            stopBtn.classList.remove('d-none');
            status.textContent = 'Arahkan kamera ke QR Code pada sertifikat.';
            message.textContent = 'Kamera aktif. QR Code akan otomatis dibuka pada halaman verifikasi.';
            message.className = 'small mt-3 text-muted';
            scanning = true;
            scanLoop();
        } catch (error) {
            stopCamera();
            message.textContent = 'Tidak dapat mengakses kamera. Pastikan izin kamera diberikan atau gunakan input manual.';
            message.className = 'small mt-3 text-danger';
        }
    });

    stopBtn.addEventListener('click', stopCamera);
    window.addEventListener('pagehide', stopCamera);
});
</script>
@endpush
