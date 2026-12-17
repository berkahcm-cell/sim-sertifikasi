@extends('layouts.app')

@section('title', 'Detail Keputusan Sertifikasi')

@section('page-header')
    <x-page-header :title="'Keputusan '.($decision->decision_number ?? '-')" :subtitle="($decision->registration?->applicant?->name ?? '-').' &middot; '.($decision->scheme?->name ?? '-').' &middot; Versi '.$decision->version_number">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => $isAsesi ? 'Keputusan Sertifikasi Saya' : 'Keputusan Sertifikasi', 'url' => route('certification-decisions.index')],
                ['label' => $decision->decision_number ?? 'Keputusan'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @if ($can['print'])
                <a href="{{ route('certification-decisions.print', $decision) }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i> Pratinjau</a>
                <a href="{{ route('certification-decisions.pdf', $decision) }}" target="_blank" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf me-1"></i> PDF</a>
            @endif
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <div class="fw-semibold mb-1">Periksa kembali data:</div>
            <ul class="mb-0 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (! $decision->is_current)
        <div class="alert alert-secondary small">
            Ini adalah versi riwayat (tidak aktif). Versi ini tetap disimpan dan tidak dapat diubah.
            @if ($decision->supersededBy)
                Digantikan oleh <span class="font-monospace">{{ $decision->supersededBy->decision_number }}</span> (versi {{ $decision->supersededBy->version_number }}).
            @endif
        </div>
    @endif

    @if ($decision->supersedes)
        <div class="alert alert-info small">
            Versi koreksi dari <span class="font-monospace">{{ $decision->supersedes->decision_number }}</span> (versi {{ $decision->supersedes->version_number }}).
        </div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="card sim-card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Ringkasan Keputusan</span>
                    <span class="badge text-bg-{{ $decision->decision_status?->badgeClass() ?? 'secondary' }}">
                        {{ $decision->decision_status?->label() ?? '-' }}
                    </span>
                </div>
                <div class="card-body">
                    <div class="row g-3 small">
                        <div class="col-md-6">
                            <div class="text-muted">Nomor Keputusan</div>
                            <div class="fw-semibold font-monospace">{{ $decision->decision_number ?? '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Versi / Status Aktif</div>
                            <div class="fw-semibold">
                                Versi {{ $decision->version_number }}
                                &middot; {{ $decision->is_current ? 'Aktif' : 'Riwayat' }}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Asesi</div>
                            <div class="fw-semibold">{{ $decision->registration?->applicant?->name ?? $decision->applicant?->name ?? '-' }}</div>
                            <div class="text-muted font-monospace">{{ $decision->registration?->registration_number ?? '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Skema / Versi</div>
                            <div class="fw-semibold">{{ $decision->scheme?->name ?? '-' }}</div>
                            <div class="text-muted">{{ $decision->scheme?->code ?? '-' }} &middot; v{{ $decision->schemeVersion?->version ?? '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">TUK / Mitra</div>
                            <div class="fw-semibold">{{ $decision->tuk?->name ?? '-' }}</div>
                            <div class="text-muted">{{ $decision->mitra?->name ?? '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Rekomendasi Asesor (terpisah)</div>
                            <div>
                                <span class="badge text-bg-{{ $decision->assessor_recommendation?->badgeClass() ?? 'secondary' }}">
                                    {{ $decision->assessor_recommendation?->label() ?? '-' }}
                                </span>
                            </div>
                            <div class="text-muted">Bukan keputusan sertifikasi otomatis.</div>
                        </div>
                        @if ($decision->assessmentResult)
                            <div class="col-md-6">
                                <div class="text-muted">Laporan Hasil Asesmen</div>
                                <div class="fw-semibold font-monospace">{{ $decision->assessmentResult->result_number ?? '-' }}</div>
                                <div class="text-muted">
                                    {{ $decision->assessmentResult->result_status?->label() ?? '-' }}
                                </div>
                            </div>
                        @endif
                        <div class="col-md-6">
                            <div class="text-muted">Ditetapkan Oleh</div>
                            <div class="fw-semibold">{{ $decision->decider?->name ?? '-' }}</div>
                            <div class="text-muted">{{ $decision->decided_at?->format('d-m-Y H:i') ?? '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Pengambil Keputusan Ditugaskan</div>
                            <div class="fw-semibold">{{ $decision->assignedDecider?->name ?? '-' }}</div>
                            <div class="text-muted">
                                {{ $decision->assigned_at?->format('d-m-Y H:i') ?? '-' }}
                                @if ($decision->assigner)
                                    oleh {{ $decision->assigner->name }}
                                @endif
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Penyetuju Independen</div>
                            <div class="fw-semibold">{{ $decision->approver?->name ?? '-' }}</div>
                            <div class="text-muted">{{ $decision->approved_at?->format('d-m-Y H:i') ?? '-' }}</div>
                        </div>
                        @if ($decision->effective_date || $decision->expiry_date)
                            <div class="col-md-6">
                                <div class="text-muted">Masa Berlaku Keputusan</div>
                                <div class="fw-semibold">
                                    {{ $decision->effective_date?->format('d-m-Y') ?? '-' }}
                                    &ndash;
                                    {{ $decision->expiry_date?->format('d-m-Y') ?? '-' }}
                                </div>
                            </div>
                        @endif
                        <div class="col-12">
                            <div class="text-muted">Catatan</div>
                            <div>{{ $decision->notes ?: '-' }}</div>
                        </div>
                        @if ($can['internalNotes'])
                            <div class="col-12">
                                <div class="text-muted">Catatan Keputusan (internal)</div>
                                <div>{{ $decision->decision_notes ?: '-' }}</div>
                            </div>
                            <div class="col-12">
                                <div class="text-muted">Alasan Keputusan / Pengembalian / Pembatalan (internal)</div>
                                <div>{{ $decision->decision_reason ?: '-' }}</div>
                            </div>
                        @endif
                        @if ($decision->revoked_at && $can['internalNotes'])
                            <div class="col-12">
                                <div class="text-muted">Dibatalkan</div>
                                <div>
                                    {{ $decision->revoked_at->format('d-m-Y H:i') }}
                                    &middot; {{ $decision->revocation_reason ?: '-' }}
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card sim-card h-100">
                <div class="card-header fw-semibold">Kelayakan &amp; Keterkaitan</div>
                <div class="card-body small">
                    @if (! $isAsesi)
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Pemeriksaan kelayakan</span>
                            <span class="badge text-bg-{{ $eligibility['eligible'] ? 'success' : 'warning' }}">
                                {{ $eligibility['passed'] }}/{{ $eligibility['total'] }} valid
                            </span>
                        </div>
                    @endif
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Rekomendasi asesor</span>
                        <span>{{ $decision->assessor_recommendation?->label() ?? '-' }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Status sampel</span>
                        <span class="font-monospace">{{ $decision->status?->value ?? '-' }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Dibuat</span>
                        <span>{{ $decision->created_at?->format('d-m-Y H:i') ?? '-' }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Pembuat</span>
                        <span>{{ $decision->creator?->name ?? '-' }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Terakhir diubah</span>
                        <span>{{ $decision->updated_at?->format('d-m-Y H:i') ?? '-' }}</span>
                    </div>
                    @if ($decision->document_hash && $can['internalNotes'])
                        <hr>
                        <div class="text-muted">Hash dokumen terakhir</div>
                        <div class="font-monospace" style="word-break: break-all;">{{ $decision->document_hash }}</div>
                        <div class="text-muted">
                            Template v{{ $decision->document_template_version ?? '-' }}
                            &middot; {{ $decision->document_generated_at?->format('d-m-Y H:i') ?? '-' }}
                        </div>
                    @endif
                    <div class="alert alert-warning small mt-3 mb-0">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        Keputusan sertifikasi bukan penerbitan sertifikat. Sertifikat diterbitkan melalui modul terpisah.
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if (! $isAsesi)
        <div class="card sim-card mb-3">
            <div class="card-header fw-semibold">Pemeriksaan Kelayakan ({{ $eligibility['passed'] }}/{{ $eligibility['total'] }})</div>
            <div class="card-body">
                @if ($eligibility['checks'] === [])
                    <div class="alert alert-warning small mb-0">{{ implode(' ', $eligibility['reasons']) }}</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 4%;">No.</th>
                                    <th style="width: 30%;">Pemeriksaan</th>
                                    <th style="width: 14%;">Status</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($eligibility['checks'] as $check)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td class="small">{{ $check['label'] }}</td>
                                        <td>
                                            <span class="badge text-bg-{{ $check['status']->badgeClass() }}">{{ $check['status']->label() }}</span>
                                        </td>
                                        <td class="small">{{ $check['message'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    @endif

    @if ($can['assign'] || $can['startReview'] || $can['approve'] || $can['decide'] || $can['return'] || $can['defer'] || $can['cancel'] || $can['correct'])
        <div class="card sim-card mb-3">
            <div class="card-header fw-semibold">Tindakan Alur Kerja</div>
            <div class="card-body">
                <div class="row g-3">
                    @if ($can['assign'])
                        <div class="col-lg-6">
                            <form method="POST" action="{{ route('certification-decisions.assign', $decision) }}" class="border rounded p-3 h-100">
                                @csrf
                                <div class="fw-semibold small mb-2">Tugaskan Pengambil Keputusan</div>
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Pengguna (role direktur / sesuai konfigurasi)</label>
                                    <select name="decider_id" class="form-select" required>
                                        <option value="">Pilih pengguna</option>
                                        @foreach ($deciderOptions as $option)
                                            <option value="{{ $option->id }}">{{ $option->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Catatan penugasan (opsional)</label>
                                    <textarea name="notes" rows="2" class="form-control"></textarea>
                                </div>
                                <button class="btn btn-primary btn-sm w-100"><i class="bi bi-person-check me-1"></i> Tugaskan</button>
                            </form>
                        </div>
                    @endif

                    @if ($can['startReview'])
                        <div class="col-lg-6">
                            <form method="POST" action="{{ route('certification-decisions.review.start', $decision) }}" class="border rounded p-3 h-100">
                                @csrf
                                <div class="fw-semibold small mb-2">Mulai Review</div>
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Catatan (opsional)</label>
                                    <textarea name="notes" rows="2" class="form-control"></textarea>
                                </div>
                                <button class="btn btn-info btn-sm w-100"><i class="bi bi-search me-1"></i> Mulai Review Keputusan</button>
                            </form>
                        </div>
                    @endif

                    @if ($can['approve'])
                        <div class="col-lg-6">
                            <form method="POST" action="{{ route('certification-decisions.review.approve', $decision) }}" class="border rounded p-3 h-100">
                                @csrf
                                <div class="fw-semibold small mb-2">Persetujuan Independen</div>
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Catatan persetujuan (opsional)</label>
                                    <textarea name="notes" rows="2" class="form-control"></textarea>
                                </div>
                                <button class="btn btn-success btn-sm w-100"><i class="bi bi-check2-circle me-1"></i> Catat Persetujuan</button>
                                @if ($requireSecondApproval && ! $hasApproval)
                                    <div class="small text-warning-emphasis mt-2">Persetujuan independen wajib sebelum keputusan final ditetapkan.</div>
                                @endif
                            </form>
                        </div>
                    @endif

                    @if ($can['decide'])
                        <div class="col-lg-6">
                            <form method="POST" action="{{ route('certification-decisions.decide', $decision) }}" class="border rounded p-3 h-100">
                                @csrf
                                <div class="fw-semibold small mb-2">Tetapkan Keputusan Final</div>
                                @if ($requireSecondApproval && ! $hasApproval)
                                    <div class="alert alert-warning small">
                                        Persetujuan independen belum tersedia. Keputusan final belum dapat ditetapkan.
                                    </div>
                                @endif
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Status Keputusan</label>
                                    <select name="decision_status" class="form-select" required>
                                        <option value="">Pilih keputusan</option>
                                        @foreach ($finalStatuses as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Alasan Keputusan (minimal 10 karakter)</label>
                                    <textarea name="decision_reason" rows="3" class="form-control" required minlength="10"></textarea>
                                </div>
                                <div class="row g-2 mb-2">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Tanggal Berlaku</label>
                                        <input type="date" name="effective_date" class="form-control">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Tanggal Kedaluwarsa</label>
                                        <input type="date" name="expiry_date" class="form-control">
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Catatan Keputusan (opsional)</label>
                                    <textarea name="decision_notes" rows="2" class="form-control">{{ $decision->decision_notes }}</textarea>
                                </div>
                                <button class="btn btn-primary btn-sm w-100" onsubmit="return confirm('Tetapkan keputusan final? Setelah ditetapkan, isi keputusan tidak dapat diubah; koreksi dilakukan dengan versi baru.');">
                                    <i class="bi bi-check2-square me-1"></i> Tetapkan Keputusan
                                </button>
                                <div class="small text-muted mt-2">Keputusan final tidak menerbitkan sertifikat secara otomatis.</div>
                            </form>
                        </div>
                    @endif

                    @if ($can['return'])
                        <div class="col-lg-6">
                            <form method="POST" action="{{ route('certification-decisions.return', $decision) }}" class="border rounded p-3 h-100">
                                @csrf
                                <div class="fw-semibold small mb-2">Kembalikan untuk Perbaikan</div>
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Alasan pengembalian (minimal 10 karakter)</label>
                                    <textarea name="reason" rows="2" class="form-control" required minlength="10"></textarea>
                                </div>
                                <button class="btn btn-warning btn-sm w-100"><i class="bi bi-arrow-return-left me-1"></i> Kembalikan</button>
                            </form>
                        </div>
                    @endif

                    @if ($can['defer'])
                        <div class="col-lg-6">
                            <form method="POST" action="{{ route('certification-decisions.defer', $decision) }}" class="border rounded p-3 h-100">
                                @csrf
                                <div class="fw-semibold small mb-2">Tunda Keputusan</div>
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Alasan penundaan (minimal 10 karakter)</label>
                                    <textarea name="reason" rows="2" class="form-control" required minlength="10"></textarea>
                                </div>
                                <button class="btn btn-secondary btn-sm w-100"><i class="bi bi-pause-circle me-1"></i> Tunda</button>
                            </form>
                        </div>
                    @endif

                    @if ($can['cancel'])
                        <div class="col-lg-6">
                            <form method="POST" action="{{ route('certification-decisions.cancel', $decision) }}" class="border rounded p-3 h-100" onsubmit="return confirm('Batalkan keputusan ini? Tindakan ini tercatat pada riwayat dan audit.');">
                                @csrf
                                <div class="fw-semibold small mb-2">Batalkan Keputusan (belum final)</div>
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Alasan pembatalan (minimal 10 karakter)</label>
                                    <textarea name="reason" rows="2" class="form-control" required minlength="10"></textarea>
                                </div>
                                <button class="btn btn-danger btn-sm w-100"><i class="bi bi-x-circle me-1"></i> Batalkan</button>
                                <div class="small text-muted mt-2">Keputusan final tidak dapat dibatalkan langsung; gunakan versi koreksi.</div>
                            </form>
                        </div>
                    @endif

                    @if ($can['correct'])
                        <div class="col-lg-6">
                            <form method="POST" action="{{ route('certification-decisions.correct', $decision) }}" class="border rounded p-3 h-100">
                                @csrf
                                <div class="fw-semibold small mb-2">Buat Versi Koreksi</div>
                                <div class="alert alert-info small py-2">
                                    Versi lama tetap tersimpan sebagai riwayat dan dinonaktifkan. Versi baru dibuat sebagai draf dan harus melalui alur review/penetapan kembali.
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Alasan koreksi (minimal 10 karakter)</label>
                                    <textarea name="reason" rows="2" class="form-control" required minlength="10"></textarea>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Catatan versi baru (opsional)</label>
                                    <textarea name="decision_notes" rows="2" class="form-control">{{ $decision->decision_notes }}</textarea>
                                </div>
                                <button class="btn btn-outline-primary btn-sm w-100"><i class="bi bi-arrow-repeat me-1"></i> Buat Versi Koreksi</button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    @if (! $isAsesi)
        <div class="row g-3 mb-3">
            <div class="col-lg-6">
                <div class="card sim-card h-100">
                    <div class="card-header fw-semibold">Riwayat Review</div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr><th>Waktu</th><th>Pemeriksa</th><th>Status</th><th>Catatan</th></tr>
                            </thead>
                            <tbody>
                                @forelse ($decision->reviews as $review)
                                    <tr>
                                        <td class="small">{{ $review->reviewed_at?->format('d-m-Y H:i') ?? '-' }}</td>
                                        <td class="small">{{ $review->reviewer?->name ?? '-' }}</td>
                                        <td>
                                            <span class="badge text-bg-{{ $review->review_status?->badgeClass() ?? 'secondary' }}">
                                                {{ $review->review_status?->label() ?? '-' }}
                                            </span>
                                        </td>
                                        <td class="small">{{ $review->review_notes ?: '-' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted py-3">Belum ada review.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card sim-card h-100">
                    <div class="card-header fw-semibold">Riwayat Persetujuan</div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr><th>Waktu</th><th>Penyetuju</th><th>Level</th><th>Status</th><th>Catatan</th></tr>
                            </thead>
                            <tbody>
                                @forelse ($decision->approvals as $approval)
                                    <tr>
                                        <td class="small">{{ $approval->approved_at?->format('d-m-Y H:i') ?? '-' }}</td>
                                        <td class="small">{{ $approval->approver?->name ?? '-' }}</td>
                                        <td class="small">{{ $approval->approval_level }}</td>
                                        <td>
                                            <span class="badge text-bg-{{ $approval->approval_status?->badgeClass() ?? 'secondary' }}">
                                                {{ $approval->approval_status?->label() ?? '-' }}
                                            </span>
                                        </td>
                                        <td class="small">{{ $approval->notes ?: '-' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted py-3">Belum ada persetujuan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="card sim-card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Lampiran Pendukung</span>
                <span class="text-muted small">Berkas privat</span>
            </div>
            <div class="card-body">
                @if ($can['manageDocuments'])
                    <form method="POST" action="{{ route('certification-decisions.attachments.store', $decision) }}" enctype="multipart/form-data" class="row g-2 align-items-end mb-3">
                        @csrf
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Berkas</label>
                            <input type="file" name="file" class="form-control" required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Judul (opsional)</label>
                            <input type="text" name="title" class="form-control" maxlength="200">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Catatan (opsional)</label>
                            <input type="text" name="notes" class="form-control" maxlength="2000">
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-primary w-100"><i class="bi bi-upload me-1"></i> Unggah</button>
                        </div>
                    </form>
                @endif
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr><th>Berkas</th><th>Judul / Catatan</th><th>Ukuran</th><th>Diunggah</th><th class="text-end">Aksi</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($decision->attachments as $attachment)
                                <tr>
                                    <td class="small">
                                        <div class="fw-semibold">{{ $attachment->original_name }}</div>
                                        <div class="text-muted font-monospace">{{ $attachment->checksum ? substr($attachment->checksum, 0, 16).'...' : '-' }}</div>
                                    </td>
                                    <td class="small">
                                        <div>{{ $attachment->metadata['title'] ?? '-' }}</div>
                                        <div class="text-muted">{{ $attachment->metadata['notes'] ?? '' }}</div>
                                    </td>
                                    <td class="small">{{ number_format(((int) $attachment->size) / 1024, 1) }} KB</td>
                                    <td class="small">
                                        {{ $attachment->created_at?->format('d-m-Y H:i') ?? '-' }}
                                        <div class="text-muted">{{ $attachment->uploader?->name ?? '-' }}</div>
                                    </td>
                                    <td class="text-end">
                                        @if ($can['downloadAttachment'])
                                            <a href="{{ route('certification-decisions.attachments.download', [$decision, $attachment]) }}" class="btn btn-sm btn-outline-primary">Unduh</a>
                                        @endif
                                        @if ($can['manageDocuments'])
                                            <form method="POST" action="{{ route('certification-decisions.attachments.destroy', [$decision, $attachment]) }}" class="d-inline" onsubmit="return confirm('Hapus lampiran ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">Belum ada lampiran pendukung.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card sim-card">
            <div class="card-header fw-semibold">Riwayat Perubahan</div>
            <div class="card-body">
                @if ($can['history'])
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr><th>Waktu</th><th>Aksi</th><th>Status</th><th>Oleh</th><th>Catatan</th></tr>
                            </thead>
                            <tbody>
                                @forelse ($decision->histories as $history)
                                    <tr>
                                        <td class="small">{{ $history->changed_at?->format('d-m-Y H:i') ?? $history->created_at?->format('d-m-Y H:i') }}</td>
                                        <td class="small">{{ $history->action }}</td>
                                        <td class="small">
                                            {{ $history->previous_status ?? '-' }} &rarr; {{ $history->new_status ?? '-' }}
                                        </td>
                                        <td class="small">{{ $history->actor?->name ?? 'Sistem' }}</td>
                                        <td class="small">{{ $history->notes }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted py-3">Belum ada riwayat.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="alert alert-secondary small mb-0">Riwayat internal tidak ditampilkan untuk peran Anda.</div>
                @endif
            </div>
        </div>
    @endif
@endsection
