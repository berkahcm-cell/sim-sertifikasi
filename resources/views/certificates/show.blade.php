@extends('layouts.app')

@section('title', 'Detail Sertifikat '.$certificate->certificate_number)

@section('page-header')
    <x-page-header title="Sertifikat {{ $certificate->certificate_number }}" subtitle="Detail sertifikat digital, status verifikasi publik, siklus hidup, penggantian, dan riwayat audit.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Sertifikat Digital', 'url' => route('certificates.index')],
                ['label' => $certificate->certificate_number],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('certificates.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
            @if ($can['print'])
                <a href="{{ route('certificates.print', $certificate) }}" class="btn btn-outline-primary" target="_blank" rel="noopener">
                    <i class="bi bi-printer me-1"></i> Cetak
                </a>
            @endif
            @if ($can['download'])
                <a href="{{ route('certificates.download', $certificate) }}" class="btn btn-primary">
                    <i class="bi bi-file-earmark-pdf me-1"></i> Unduh PDF
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('certificates._flash')

    @php
        $status = $certificate->status;
        $isExpiredByDate = in_array($status?->value, ['issued', 'active'], true)
            && $certificate->valid_until !== null
            && $certificate->valid_until->toDateString() < now('Asia/Jakarta')->toDateString();

        if ($isExpiredByDate) {
            $status = \App\Enums\CertificateStatus::Expired;
        }

        $canActivate = $can['activate'] && $certificate->status === \App\Enums\CertificateStatus::Issued;
        $canSuspend = $can['suspend'] && $certificate->status === \App\Enums\CertificateStatus::Active;
        $canReactivate = $can['reactivate'] && $certificate->status === \App\Enums\CertificateStatus::Suspended;
        $canRevoke = $can['revoke'] && in_array($certificate->status, [
            \App\Enums\CertificateStatus::Issued,
            \App\Enums\CertificateStatus::Active,
            \App\Enums\CertificateStatus::Suspended,
        ], true);
        $hasLifecycleAction = $canActivate || $canSuspend || $canReactivate || $canRevoke;
    @endphp

    @if ($isExpiredByDate)
        <div class="alert alert-warning small">
            <i class="bi bi-hourglass-bottom me-1"></i>
            Sertifikat telah melewati tanggal akhir berlaku dan ditampilkan sebagai <strong>Kedaluwarsa</strong> pada verifikasi publik.
        </div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="card sim-card h-100">
                <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Ringkasan Sertifikat</span>
                    <span class="badge text-bg-{{ $status?->badgeClass() ?? 'secondary' }}">{{ $status?->label() ?? '-' }}</span>
                </div>
                <div class="card-body">
                    <div class="row g-3 small">
                        <div class="col-md-6">
                            <div class="text-muted">Nomor Sertifikat</div>
                            <div class="fw-semibold font-monospace">{{ $certificate->certificate_number }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Pemegang Sertifikat</div>
                            <div class="fw-semibold">{{ $certificate->applicant?->name ?? '-' }}</div>
                            <div class="text-muted font-monospace">{{ $certificate->applicant?->nik ? substr($certificate->applicant->nik, 0, 4).'****'.substr($certificate->applicant->nik, -2) : '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Skema</div>
                            <div class="fw-semibold">{{ $certificate->scheme?->name ?? '-' }}</div>
                            <div class="text-muted">{{ $certificate->scheme?->code ?? '-' }} &middot; Versi {{ $certificate->registration?->schemeVersion?->version ?? '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Pendaftaran</div>
                            <div class="fw-semibold font-monospace">{{ $certificate->registration?->registration_number ?? '-' }}</div>
                            <div class="text-muted">Mitra: {{ $certificate->registration?->mitra?->name ?? '-' }}</div>
                            <div class="text-muted">TUK: {{ $certificate->registration?->tuk?->name ?? '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Keputusan Sertifikasi</div>
                            <div class="fw-semibold font-monospace">{{ $certificate->decision?->decision_number ?? '-' }}</div>
                            <div class="text-muted">Pengambil: {{ $certificate->decision?->decider?->name ?? $certificate->decision?->decided_by_name ?? '-' }}</div>
                            <div class="text-muted">Ditetapkan: {{ $certificate->decision?->decided_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') ?? '-' }} WIB</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Masa Berlaku</div>
                            <div class="fw-semibold">{{ $certificate->valid_from?->format('d-m-Y') ?? '-' }} s.d. {{ $certificate->valid_until?->format('d-m-Y') ?? '-' }}</div>
                            <div class="text-muted">Diterbitkan: {{ $certificate->issued_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') ?? '-' }} WIB oleh {{ $certificate->issuer?->name ?? '-' }}</div>
                        </div>
                        <div class="col-12">
                            <div class="text-muted">URL Verifikasi Publik</div>
                            <code class="small text-break">{{ $certificate->verification_url ?? '-' }}</code>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card sim-card h-100">
                <div class="card-header bg-transparent fw-semibold">Dokumen dan Integritas</div>
                <div class="card-body small">
                    <div class="mb-2">
                        <div class="text-muted">Template</div>
                        <div class="fw-semibold">{{ $certificate->template?->name ?? '-' }} (v{{ $certificate->template_version ?? $certificate->template?->version ?? '-' }})</div>
                        <div class="text-muted">Label: {{ $certificate->template?->label ?: config('sim_serti.certificate_pdf_label', 'DRAFT TEMPLATE') }}</div>
                    </div>
                    <div class="mb-2">
                        <div class="text-muted">PDF Immutable</div>
                        @if ($certificate->pdf_hash)
                            <div><span class="badge text-bg-success">Terkunci SHA-256</span></div>
                            <div class="font-monospace text-break mt-1">{{ $certificate->pdf_hash }}</div>
                            <div class="text-muted">Dibentuk: {{ $certificate->pdf_generated_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') ?? '-' }} WIB</div>
                        @else
                            <div><span class="badge text-bg-secondary">Belum dibentuk</span></div>
                            <div class="text-muted mt-1">PDF akan dibentuk dari snapshot saat diunduh.</div>
                        @endif
                    </div>
                    <div class="mb-2">
                        <div class="text-muted">Snapshot Data</div>
                        <div>
                            @if (is_array($certificate->snapshot) && $certificate->snapshot !== [])
                                <span class="badge text-bg-info">Tersimpan &amp; Terkunci</span>
                            @else
                                <span class="badge text-bg-warning">Dibentuk saat cetak/unduh</span>
                            @endif
                        </div>
                    </div>
                    @if ($certificate->replacement_of_certificate_id)
                        <div class="alert alert-info small mb-0 mt-3">
                            Sertifikat ini merupakan pengganti dari
                            @if ($certificate->replacementOf)
                                <a href="{{ route('certificates.show', $certificate->replacementOf) }}" class="font-monospace">{{ $certificate->replacementOf->certificate_number }}</a>.
                            @else
                                sertifikat #{{ $certificate->replacement_of_certificate_id }}.
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if ($certificate->suspension_reason || $certificate->revocation_reason)
        <div class="alert alert-warning small">
            @if ($certificate->suspension_reason)
                <div><strong>Alasan penangguhan:</strong> {{ $certificate->suspension_reason }}</div>
            @endif
            @if ($certificate->revocation_reason)
                <div><strong>Alasan pencabutan:</strong> {{ $certificate->revocation_reason }}</div>
            @endif
        </div>
    @endif

    <div class="card sim-card mb-3">
        <div class="card-header bg-transparent fw-semibold">Siklus Hidup Sertifikat</div>
        <div class="card-body">
            @if ($hasLifecycleAction)
                <div class="row g-3">
                    @if ($canActivate)
                        <div class="col-md-6">
                            <form method="POST" action="{{ route('certificates.activate', $certificate) }}" class="border rounded p-3 h-100">
                                @csrf
                                <div class="fw-semibold mb-1">Aktifkan Sertifikat</div>
                                <p class="small text-muted">Sertifikat berstatus Diterbitkan akan menjadi Aktif dan dinyatakan valid pada verifikasi publik.</p>
                                <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-check-circle me-1"></i> Aktifkan</button>
                            </form>
                        </div>
                    @endif
                    @if ($canSuspend)
                        <div class="col-md-6">
                            <form method="POST" action="{{ route('certificates.suspend', $certificate) }}" class="border rounded p-3 h-100">
                                @csrf
                                <label class="form-label fw-semibold" for="suspend-reason">Tangguhkan Sertifikat</label>
                                <textarea id="suspend-reason" name="reason" rows="2" minlength="10" required class="form-control mb-2" placeholder="Alasan penangguhan (minimal 10 karakter)">{{ old('reason') }}</textarea>
                                <button type="submit" class="btn btn-warning btn-sm"><i class="bi bi-pause-circle me-1"></i> Tangguhkan</button>
                            </form>
                        </div>
                    @endif
                    @if ($canReactivate)
                        <div class="col-md-6">
                            <form method="POST" action="{{ route('certificates.reactivate', $certificate) }}" class="border rounded p-3 h-100">
                                @csrf
                                <label class="form-label fw-semibold" for="reactivate-reason">Aktifkan Kembali</label>
                                <input id="reactivate-reason" type="text" name="reason" class="form-control mb-2" placeholder="Catatan pengaktifan kembali (opsional)">
                                <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-arrow-clockwise me-1"></i> Aktifkan Kembali</button>
                            </form>
                        </div>
                    @endif
                    @if ($canRevoke)
                        <div class="col-md-6">
                            <form method="POST" action="{{ route('certificates.revoke', $certificate) }}" class="border border-danger rounded p-3 h-100" onsubmit="return confirm('Cabut sertifikat ini? Status pencabutan tidak dapat dibatalkan.')">
                                @csrf
                                <label class="form-label fw-semibold text-danger" for="revoke-reason">Cabut Sertifikat</label>
                                <textarea id="revoke-reason" name="reason" rows="2" minlength="10" required class="form-control mb-2" placeholder="Alasan pencabutan (minimal 10 karakter)"></textarea>
                                <button type="submit" class="btn btn-danger btn-sm"><i class="bi bi-slash-circle me-1"></i> Cabut Sertifikat</button>
                            </form>
                        </div>
                    @endif
                </div>
            @else
                <div class="small text-muted">
                    Tidak ada aksi siklus hidup yang tersedia untuk status <strong>{{ $certificate->status?->label() }}</strong> atau peran Anda.
                </div>
            @endif
        </div>
    </div>

    <div class="card sim-card mb-3">
        <div class="card-header bg-transparent fw-semibold">Penggantian Sertifikat</div>
        <div class="card-body">
            @if ($can['requestReplacement'])
                <form method="POST" action="{{ route('certificates.replacements.store', $certificate) }}" class="row g-2 align-items-end mb-3">
                    @csrf
                    <div class="col-md-9">
                        <label class="form-label small fw-semibold" for="replacement-reason">Ajukan Penggantian</label>
                        <textarea id="replacement-reason" name="reason" rows="2" minlength="10" required class="form-control" placeholder="Alasan penggantian (minimal 10 karakter)"></textarea>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-outline-primary w-100"><i class="bi bi-arrow-repeat me-1"></i> Ajukan Penggantian</button>
                    </div>
                </form>
            @endif

            @forelse ($certificate->replacements as $replacement)
                <div class="border rounded p-3 mb-2">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                        <div class="small">
                            <div class="fw-semibold">
                                Permintaan #{{ $replacement->id }}
                                <span class="badge text-bg-{{ $replacement->status?->badgeClass() ?? 'secondary' }}">{{ $replacement->status?->label() ?? '-' }}</span>
                            </div>
                            <div>Alasan: {{ $replacement->reason }}</div>
                            <div class="text-muted">
                                Diajukan oleh {{ $replacement->requester?->name ?? '-' }} pada {{ $replacement->created_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') ?? '-' }} WIB
                            </div>
                            @if ($replacement->reviewed_at)
                                <div class="text-muted">
                                    Ditinjau oleh {{ $replacement->reviewer?->name ?? '-' }} pada {{ $replacement->reviewed_at->timezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB
                                </div>
                            @endif
                            @if ($replacement->review_notes)
                                <div>Catatan tinjauan: {{ $replacement->review_notes }}</div>
                            @endif
                            @if ($replacement->replacementCertificate)
                                <div>
                                    Sertifikat pengganti:
                                    <a href="{{ route('certificates.show', $replacement->replacementCertificate) }}" class="font-monospace">{{ $replacement->replacementCertificate->certificate_number }}</a>
                                </div>
                            @endif
                        </div>
                    </div>

                    @if ($replacement->status === \App\Enums\CertificateReplacementStatus::Pending && $can['approveReplacement'])
                        <div class="row g-2 mt-2">
                            <div class="col-md-6">
                                <form method="POST" action="{{ route('certificates.replacements.approve', [$certificate, $replacement]) }}" class="border rounded p-2">
                                    @csrf
                                    <label class="form-label small fw-semibold" for="approve-notes-{{ $replacement->id }}">Catatan Persetujuan (opsional)</label>
                                    <input id="approve-notes-{{ $replacement->id }}" type="text" name="review_notes" class="form-control form-control-sm mb-2" maxlength="2000">
                                    <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Setujui penggantian? Sertifikat lama akan ditandai Digantikan dan sertifikat baru diterbitkan.')">
                                        <i class="bi bi-check2-circle me-1"></i> Setujui &amp; Terbitkan Pengganti
                                    </button>
                                </form>
                            </div>
                            <div class="col-md-6">
                                <form method="POST" action="{{ route('certificates.replacements.reject', [$certificate, $replacement]) }}" class="border rounded p-2">
                                    @csrf
                                    <label class="form-label small fw-semibold" for="reject-notes-{{ $replacement->id }}">Catatan Penolakan (wajib, min. 10 karakter)</label>
                                    <input id="reject-notes-{{ $replacement->id }}" type="text" name="review_notes" class="form-control form-control-sm mb-2" minlength="10" required maxlength="2000">
                                    <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-x-circle me-1"></i> Tolak</button>
                                </form>
                            </div>
                        </div>
                    @endif
                </div>
            @empty
                <div class="small text-muted">Belum ada permintaan penggantian untuk sertifikat ini.</div>
            @endforelse

            @if ($certificate->replacementsMade->isNotEmpty())
                <div class="small mt-3">
                    <div class="fw-semibold mb-1">Menjadi sertifikat pengganti untuk:</div>
                    @foreach ($certificate->replacementsMade as $made)
                        <div>
                            <a href="{{ route('certificates.show', $made->certificate) }}" class="font-monospace">{{ $made->certificate?->certificate_number ?? '#'.$made->certificate_id }}</a>
                            <span class="text-muted">(permintaan #{{ $made->id }}, {{ $made->status?->label() }})</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    @if ($can['viewHistory'])
        <div class="card sim-card mb-3">
            <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Riwayat Siklus Hidup (Terbaru)</span>
                <a href="{{ route('certificates.history', $certificate) }}" class="small text-decoration-none">Lihat semua riwayat</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Aksi</th>
                            <th>Status</th>
                            <th>Alasan</th>
                            <th>Pelaku</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($certificate->histories ?? [] as $history)
                            <tr class="small">
                                <td>{{ $history->occurred_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') ?? '-' }} WIB</td>
                                <td class="font-monospace">{{ $history->action }}</td>
                                <td>{{ $history->from_status?->label() ?? '-' }} &rarr; {{ $history->to_status?->label() ?? '-' }}</td>
                                <td>{{ $history->reason ?? '-' }}</td>
                                <td>{{ $history->actor?->name ?? 'Sistem' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">Belum ada riwayat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($can['viewVerifications'])
        <div class="card sim-card">
            <div class="card-header bg-transparent fw-semibold">Riwayat Verifikasi Publik (Terbaru)</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Hasil</th>
                            <th>Hash Kode</th>
                            <th>Hash IP</th>
                            <th>Hash User-Agent</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($certificate->verifications ?? [] as $verification)
                            <tr class="small">
                                <td>{{ $verification->verified_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i:s') ?? '-' }} WIB</td>
                                <td><span class="badge text-bg-{{ $verification->result?->badgeClass() ?? 'secondary' }}">{{ $verification->result?->label() ?? '-' }}</span></td>
                                <td class="font-monospace" title="{{ $verification->verification_code }}">{{ $verification->verification_code ? substr($verification->verification_code, 0, 12).'…' : '-' }}</td>
                                <td class="font-monospace" title="{{ $verification->ip_hash }}">{{ $verification->ip_hash ? substr($verification->ip_hash, 0, 12).'…' : '-' }}</td>
                                <td class="font-monospace" title="{{ $verification->user_agent_hash }}">{{ $verification->user_agent_hash ? substr($verification->user_agent_hash, 0, 12).'…' : '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">Belum ada verifikasi publik.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
