@extends('layouts.app')

@section('title', $document->title)

@section('page-header')
    <x-page-header :title="$document->title" :subtitle="($type?->label() ?? $document->document_type).' · '.($document->schedule?->schedule_number ?? '-').' · '.($document->tuk?->name ?? '-')">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.physical-admin.dashboard')],
                ['label' => 'Dokumen', 'url' => route('admin.physical-admin.activities.index')],
                ['label' => $type?->shortLabel() ?? 'Dokumen'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.physical-admin.activities.show', ['schedule' => $document->assessment_schedule_id, 'tab' => 'informasi']) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Pusat Dokumen Kegiatan</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @php
        $user = auth()->user();
        $status = $document->statusEnum();
        $isFinal = $document->isFinal();
        $isDraft = $status?->isEditable() ?? false;
    @endphp

    <div class="alert alert-secondary small">
        <i class="bi bi-shield-lock me-1"></i>
        <strong>{{ $document->content['internal_label'] ?? config('sim_serti.physical_admin.internal_label', 'DOKUMEN INTERNAL LSP KOMSINDO') }}</strong> &middot;
        Status: <span class="badge text-bg-{{ $status?->badgeClass() ?? 'secondary' }}">{{ $document->statusLabel() }}</span> &middot;
        Nomor: <strong>{{ $document->document_number ?: 'Belum bernomor (diterbitkan saat finalisasi)' }}</strong> &middot;
        Versi: <strong>{{ $document->version }}</strong>
    </div>

    @if (session('status'))
        <div class="alert alert-success small">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger small">
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-12 col-xl-8">
            <div class="card sim-card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-info-circle me-1"></i> Identitas dan Sumber Data</div>
                <div class="card-body">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><th class="text-muted" style="width:30%">Jenis Dokumen</th><td>{{ $type?->label() ?? $document->document_type }}</td></tr>
                        <tr><th class="text-muted">Kegiatan</th><td>{{ $document->schedule?->schedule_number ?? '-' }} &middot; {{ $document->schedule?->title ?? '-' }}</td></tr>
                        <tr><th class="text-muted">Skema</th><td>{{ $document->scheme?->name ?? '-' }}</td></tr>
                        <tr><th class="text-muted">TUK</th><td>{{ $document->tuk?->name ?? '-' }}</td></tr>
                        <tr><th class="text-muted">Mitra</th><td>{{ $document->mitra?->name ?? '-' }}</td></tr>
                        <tr><th class="text-muted">Template</th><td>{{ $document->template?->name ?? 'Template internal bawaan' }} ({{ $document->template?->kind ?? 'internal_lsp' }})</td></tr>
                        <tr><th class="text-muted">Dibuat</th><td>{{ $document->creator?->name ?? '-' }} &middot; {{ $document->created_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') }}</td></tr>
                        <tr><th class="text-muted">Diajukan</th><td>{{ $document->submitted_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') ?? '-' }}</td></tr>
                        <tr><th class="text-muted">Diperiksa / Disetujui</th><td>{{ $document->reviewer?->name ?? '-' }} / {{ $document->approver?->name ?? '-' }} &middot; {{ $document->approved_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') ?? '-' }}</td></tr>
                        <tr><th class="text-muted">Difinalisasi</th><td>{{ $document->finalizer?->name ?? '-' }} &middot; {{ $document->finalized_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') ?? '-' }}</td></tr>
                        <tr><th class="text-muted">Dicetak</th><td>{{ (int) $document->print_count }}x &middot; {{ $document->printed_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') ?? 'Belum dicetak' }}</td></tr>
                        @if ($document->revision_reason)
                            <tr><th class="text-muted">Alasan Revisi/Koreksi</th><td>{{ $document->revision_reason }}</td></tr>
                        @endif
                        @if ($document->cancel_reason)
                            <tr><th class="text-muted">Alasan Pembatalan</th><td>{{ $document->cancel_reason }}</td></tr>
                        @endif
                    </table>
                </div>
            </div>

            <div class="card sim-card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-journal-text me-1"></i> Ringkasan Isi Dokumen</div>
                <div class="card-body">
                    <p class="small">{{ $document->content['statement'] ?? '' }}</p>
                    @if (! empty($document->content['notes']))
                        <p class="small mb-2"><strong>Catatan:</strong> {{ $document->content['notes'] }}</p>
                    @endif
                    @if (! empty($document->content['manual_rows']))
                        <ul class="small mb-2">
                            @foreach ($document->content['manual_rows'] as $row)
                                <li>{{ $row }}</li>
                            @endforeach
                        </ul>
                    @endif
                    <div class="row g-2 small">
                        <div class="col-md-4"><div class="border rounded p-2 h-100">Peserta: <strong>{{ $document->content['summary']['participants_count'] ?? 0 }}</strong></div></div>
                        <div class="col-md-4"><div class="border rounded p-2 h-100">Asesor sah: <strong>{{ $document->content['summary']['assessors_count'] ?? 0 }}</strong></div></div>
                        <div class="col-md-4"><div class="border rounded p-2 h-100">Hasil selesai: <strong>{{ $document->content['summary']['completed_results_count'] ?? 0 }}</strong></div></div>
                        <div class="col-md-4"><div class="border rounded p-2 h-100">Keputusan final: <strong>{{ $document->content['summary']['final_decisions_count'] ?? 0 }}</strong></div></div>
                        <div class="col-md-4"><div class="border rounded p-2 h-100">Sertifikat: <strong>{{ $document->content['summary']['certificates_count'] ?? 0 }}</strong></div></div>
                        <div class="col-md-4"><div class="border rounded p-2 h-100">Dokumentasi: <strong>{{ $document->content['summary']['documentation_count'] ?? 0 }}</strong></div></div>
                    </div>
                    @if (! empty($document->content['verification']))
                        <div class="mt-2 small">
                            @if (! empty($document->content['verification']['execution_data_verified']))
                                <span class="badge text-bg-success">Data pelaksanaan terverifikasi</span>
                            @else
                                <span class="badge text-bg-warning">Data pelaksanaan belum terverifikasi</span>
                            @endif
                            @if (! empty($document->content['verification']['administrative_verification_only']))
                                <span class="badge text-bg-light border">Verifikasi administratif saja</span>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            @if ($isDraft && $user->can('update', $document))
                <div class="card sim-card mb-3">
                    <div class="card-header fw-semibold"><i class="bi bi-pencil-square me-1"></i> Ubah Draft (Catatan dan Area Manual)</div>
                    <div class="card-body">
                        <p class="small text-muted">Data hasil, rekomendasi, keputusan, dan sertifikat selalu berasal dari modul berwenang dan tidak dapat diubah dari sini.</p>
                        <form method="POST" action="{{ route('admin.physical-admin.documents.update', $document->id) }}">
                            @csrf
                            @method('PUT')
                            <div class="mb-2">
                                <label class="form-label small fw-semibold" for="statement">Pernyataan / Pembuka</label>
                                <textarea id="statement" name="statement" rows="2" class="form-control" maxlength="2000">{{ old('statement', $document->content['statement'] ?? '') }}</textarea>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold" for="notes">Catatan Internal</label>
                                <textarea id="notes" name="notes" rows="2" class="form-control" maxlength="4000">{{ old('notes', $document->content['notes'] ?? '') }}</textarea>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold" for="manual_rows">Baris Manual Tambahan (satu per baris)</label>
                                <textarea id="manual_rows" name="manual_rows" rows="3" class="form-control" maxlength="4000">{{ old('manual_rows', implode("\n", $document->content['manual_rows'] ?? [])) }}</textarea>
                            </div>
                            <div class="mb-2">
                                <div class="small fw-semibold mb-1">Penandatangan (area tanda tangan basah manual, bukan tanda tangan elektronik tersertifikasi)</div>
                                @foreach ($document->signatories as $i => $signer)
                                    <div class="row g-1 mb-1">
                                        <div class="col-md-3"><input type="text" name="signatories[{{ $i }}][role_label]" class="form-control form-control-sm" value="{{ $signer->role_label }}" placeholder="Peran" maxlength="120"></div>
                                        <div class="col-md-3"><input type="text" name="signatories[{{ $i }}][position]" class="form-control form-control-sm" value="{{ $signer->position }}" placeholder="Jabatan" maxlength="160"></div>
                                        <div class="col-md-3"><input type="text" name="signatories[{{ $i }}][name]" class="form-control form-control-sm" value="{{ $signer->name }}" placeholder="Nama (kosongkan untuk manual)" maxlength="180"></div>
                                        <div class="col-md-3"><input type="text" name="signatories[{{ $i }}][organization]" class="form-control form-control-sm" value="{{ $signer->organization }}" placeholder="Organisasi" maxlength="180"></div>
                                        <input type="hidden" name="signatories[{{ $i }}][authorization_note]" value="{{ $signer->authorization_note }}">
                                    </div>
                                @endforeach
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i> Simpan Draft</button>
                        </form>
                    </div>
                </div>
            @endif

            <div class="card sim-card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-clock-history me-1"></i> Riwayat Versi</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light"><tr><th>Versi</th><th>Status</th><th>Nomor</th><th>Alasan</th><th>Oleh</th><th>Waktu</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($document->versions as $version)
                                <tr>
                                    <td>{{ $version->version }}</td>
                                    <td>{{ $version->status }}</td>
                                    <td>{{ $version->document_number ?? '-' }}</td>
                                    <td class="small">{{ $version->revision_reason ?: '-' }}</td>
                                    <td class="small">{{ $version->creator?->name ?? '-' }}</td>
                                    <td class="small">{{ $version->created_at?->format('d-m-Y H:i') }}</td>
                                    <td class="text-end"><span class="text-muted small">Hash {{ substr((string) $version->snapshot_hash, 0, 10) }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted">Belum ada snapshot versi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card sim-card">
                <div class="card-header fw-semibold"><i class="bi bi-printer me-1"></i> Riwayat Pencetakan</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light"><tr><th>Format</th><th>Tujuan</th><th>Versi</th><th>Oleh</th><th>Waktu</th></tr></thead>
                        <tbody>
                            @forelse ($document->printLogs as $log)
                                <tr>
                                    <td>{{ $log->format }}</td>
                                    <td>{{ $log->purpose }}</td>
                                    <td>{{ $log->version }}</td>
                                    <td>{{ $log->printer?->name ?? '-' }}</td>
                                    <td class="small">{{ $log->printed_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted">Belum ada riwayat pencetakan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-4">
            <div class="card sim-card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-gear me-1"></i> Tindakan Dokumen</div>
                <div class="card-body d-grid gap-2">
                    <a href="{{ route('admin.physical-admin.documents.preview', $document->id) }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm"><i class="bi bi-eye me-1"></i> Pratinjau Cetak</a>
                    <a href="{{ route('admin.physical-admin.documents.print', $document->id) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer me-1"></i> Halaman Cetak</a>
                    @if ($user->can('physical-admin.documents.print'))
                        <a href="{{ route('admin.physical-admin.documents.pdf', $document->id) }}" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-earmark-pdf me-1"></i> Unduh PDF</a>
                    @endif

                    @if ($isDraft && $user->can('update', $document))
                        <form method="POST" action="{{ route('admin.physical-admin.documents.refresh', $document->id) }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary btn-sm w-100"><i class="bi bi-arrow-repeat me-1"></i> Segarkan Data Sumber</button>
                        </form>
                        <form method="POST" action="{{ route('admin.physical-admin.documents.submit', $document->id) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-send me-1"></i> Ajukan untuk Pemeriksaan</button>
                        </form>
                    @endif

                    @if ($status?->value === 'under_review' && $user->can('approve', $document))
                        <form method="POST" action="{{ route('admin.physical-admin.documents.approve', $document->id) }}">
                            @csrf
                            <input type="hidden" name="note" value="">
                            <button type="submit" class="btn btn-success btn-sm w-100"><i class="bi bi-check2-circle me-1"></i> Setujui</button>
                        </form>
                        <form method="POST" action="{{ route('admin.physical-admin.documents.revision', $document->id) }}" class="border rounded p-2">
                            @csrf
                            <label class="form-label small fw-semibold" for="revision_reason">Minta Revisi</label>
                            <textarea id="revision_reason" name="reason" rows="2" class="form-control form-control-sm mb-1" required minlength="5" maxlength="1000"></textarea>
                            <button type="submit" class="btn btn-outline-danger btn-sm w-100"><i class="bi bi-arrow-counterclockwise me-1"></i> Minta Revisi</button>
                        </form>
                    @endif

                    @if ($status?->value === 'approved' && $user->can('finalize', $document))
                        <form method="POST" action="{{ route('admin.physical-admin.documents.finalize', $document->id) }}">
                            @csrf
                            <button type="submit" class="btn btn-success btn-sm w-100" onclick="return confirm('Finalisasi dokumen? Setelah final, isi dokumen tidak dapat diubah langsung.')"><i class="bi bi-shield-check me-1"></i> Finalisasi &amp; Terbitkan Nomor</button>
                        </form>
                        <div class="small text-muted">Finalisasi mengikuti aturan sumber data. Dokumen final tidak dapat diubah langsung; gunakan koreksi berversi dengan alasan.</div>
                    @endif

                    @if ($isFinal && $user->can('correct', $document))
                        <form method="POST" action="{{ route('admin.physical-admin.documents.correct', $document->id) }}" class="border rounded p-2">
                            @csrf
                            <label class="form-label small fw-semibold" for="correction_reason">Koreksi Berversi</label>
                            <textarea id="correction_reason" name="reason" rows="2" class="form-control form-control-sm mb-1" required minlength="5" maxlength="1000"></textarea>
                            <button type="submit" class="btn btn-outline-warning btn-sm w-100"><i class="bi bi-arrow-repeat me-1"></i> Buat Versi Koreksi</button>
                            <div class="small text-muted mt-1">Versi lama tetap tersimpan; nomor dokumen dipertahankan.</div>
                        </form>
                    @endif

                    @if ($status?->value === 'final' && $user->can('archive', $document))
                        <form method="POST" action="{{ route('admin.physical-admin.documents.archive', $document->id) }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-dark btn-sm w-100"><i class="bi bi-archive me-1"></i> Arsipkan Dokumen</button>
                        </form>
                    @endif

                    @if (! $isFinal && $status?->value !== 'cancelled' && $user->can('cancel', $document))
                        <form method="POST" action="{{ route('admin.physical-admin.documents.cancel', $document->id) }}" class="border rounded p-2">
                            @csrf
                            <label class="form-label small fw-semibold" for="cancel_reason">Batalkan Dokumen</label>
                            <textarea id="cancel_reason" name="reason" rows="2" class="form-control form-control-sm mb-1" required minlength="5" maxlength="1000"></textarea>
                            <button type="submit" class="btn btn-outline-danger btn-sm w-100"><i class="bi bi-x-circle me-1"></i> Batalkan</button>
                            <div class="small text-muted mt-1">Nomor yang terlanjur dibuat tetap disimpan dan tidak dipakai ulang.</div>
                        </form>
                    @endif
                </div>
            </div>

            <div class="card sim-card">
                <div class="card-header fw-semibold"><i class="bi bi-pen me-1"></i> Penandatangan</div>
                <div class="list-group list-group-flush">
                    @forelse ($document->signatories as $signer)
                        <div class="list-group-item">
                            <div class="fw-semibold small">{{ $signer->role_label }}</div>
                            <div class="small text-muted">{{ $signer->position ?: '-' }} &middot; {{ $signer->organization ?: '-' }}</div>
                            <div class="small">{{ $signer->name ?: '(area tanda tangan basah manual)' }}</div>
                            @if ($signer->authorization_note)
                                <div class="small text-muted">{{ $signer->authorization_note }}</div>
                            @endif
                        </div>
                    @empty
                        <div class="list-group-item small text-muted">Belum ada penandatangan.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
