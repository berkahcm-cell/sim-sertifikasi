@extends('layouts.app')

@section('title', 'Detail Berita Acara Asesmen')

@section('page-header')
    <x-page-header :title="$minute->title" :subtitle="'Berita acara versi '.$minute->version.' - '.$minute->status->label()">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.assessment-admin.dashboard')],
                ['label' => 'Berita Acara Asesmen', 'url' => route('admin.assessment-admin.minutes.index')],
                ['label' => 'Detail'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.assessment-admin.minutes.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
            <a href="{{ route('admin.assessment-admin.minutes.preview', $minute->id) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-eye me-1"></i> Pratinjau</a>
            @if ($canPrint)
                <a href="{{ route('admin.assessment-admin.minutes.print', $minute->id) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer me-1"></i> Cetak</a>
                <a href="{{ route('admin.assessment-admin.minutes.pdf', $minute->id) }}" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-earmark-pdf me-1"></i> PDF</a>
<a href="{{ route('admin.assessment-admin.minutes.docx', $minute->id) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-file-earmark-word me-1"></i> DOCX</a>
            @endif
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @php
        $participants = (array) $minute->participant_snapshot;
        $assessors = (array) $minute->assessor_summary_snapshot;
    @endphp

    <div class="row g-3">
        <div class="col-12 col-xl-4">
            <div class="card sim-card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-info-circle me-1"></i> Identitas &amp; Status</div>
                <div class="card-body">
                    <table class="table table-sm mb-0">
                        <tbody>
                            <tr><th style="width: 44%;">Nomor Berita Acara</th><td>{{ $minute->minutes_number ?: 'DRAFT - belum bernomor' }}</td></tr>
                            <tr><th>Nomor Registri</th><td>{{ $document->document_number ?: 'DRAFT - belum bernomor' }}</td></tr>
                            <tr><th>Status</th><td><span class="badge text-bg-{{ $minute->status->badgeClass() }}">{{ $minute->status->label() }}</span> @if ($minute->archived_at)<span class="badge text-bg-dark">Diarsipkan</span>@endif</td></tr>
                            <tr><th>Versi</th><td>{{ $minute->version }} @if ($minute->revision_of_id)<span class="badge text-bg-warning">Revisi dari #{{ $minute->revision_of_id }}</span>@endif</td></tr>
                            <tr><th>Berlaku</th><td>{{ $minute->is_current ? 'Ya' : 'Tidak' }}</td></tr>
                            <tr><th>Jadwal</th><td>{{ $minute->schedule?->schedule_number ?? '-' }} &middot; {{ $minute->meeting_date?->format('d-m-Y') ?? '-' }}</td></tr>
                            <tr><th>Tempat</th><td>{{ $minute->venue ?: '-' }}</td></tr>
                            <tr><th>TUK</th><td>{{ $minute->tuk_name_snapshot ?: '-' }}</td></tr>
                            <tr><th>Skema</th><td>{{ $minute->scheme_name_snapshot ?: '-' }} (v{{ $minute->scheme_version_snapshot ?: '-' }})</td></tr>
                            <tr><th>Disusun Oleh</th><td>{{ $minute->preparer?->name ?? '-' }}</td></tr>
                            <tr><th>Direview Oleh</th><td>{{ $minute->reviewer?->name ?? '-' }} @if ($minute->reviewed_at) <div class="text-muted small">{{ $minute->reviewed_at->timezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB</div>@endif</td></tr>
                            <tr><th>Finalisasi Oleh</th><td>{{ $minute->finalizer?->name ?? '-' }} @if ($minute->finalized_at) <div class="text-muted small">{{ $minute->finalized_at->timezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB</div>@endif</td></tr>
                            <tr><th>Alasan Revisi</th><td>{{ $minute->revision_reason ?: '-' }}</td></tr>
                            <tr><th>Catatan Review</th><td>{{ $minute->review_notes ?: '-' }}</td></tr>
                            <tr><th>Hash Konten</th><td class="small text-break">{{ $minute->content_hash ?: '-' }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card sim-card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-arrow-repeat me-1"></i> Tindakan Berita Acara</div>
                <div class="card-body d-grid gap-3">
                    @if ($minute->status === \App\Modules\CertificationAdministration\Support\MinuteStatus::Draft && $canReview)
                        <form method="POST" action="{{ route('admin.assessment-admin.minutes.review', $minute->id) }}" class="border rounded-3 p-2">
                            @csrf
                            <label class="form-label small fw-semibold" for="review-notes">Catatan Review</label>
                            <textarea id="review-notes" name="review_notes" class="form-control mb-2" rows="2" maxlength="2000">{{ old('review_notes') }}</textarea>
                            <button type="submit" class="btn btn-info btn-sm"><i class="bi bi-check2-square me-1"></i> Tandai Sudah Direview</button>
                        </form>
                    @endif

                    @if ($minute->status === \App\Modules\CertificationAdministration\Support\MinuteStatus::Reviewed && $canFinalize)
                        <form method="POST" action="{{ route('admin.assessment-admin.minutes.finalize', $minute->id) }}" class="border rounded-3 p-2">
                            @csrf
                            <div class="small text-muted mb-2">Finalisasi akan membuat nomor berita acara secara atomik. Isi final tidak dapat diubah lagi.</div>
                            <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-lock me-1"></i> Finalisasi &amp; Beri Nomor</button>
                        </form>
                    @endif

                    @if ($minute->isFinal() && $minute->archived_at === null && $canFinalize)
                        <form method="POST" action="{{ route('admin.assessment-admin.minutes.archive', $minute->id) }}" class="border rounded-3 p-2" onsubmit="return confirm('Arsipkan berita acara final ini?');">
                            @csrf
                            <div class="small text-muted mb-2">Arsip hanya untuk versi final dan tidak mengubah isi.</div>
                            <button type="submit" class="btn btn-outline-dark btn-sm"><i class="bi bi-archive me-1"></i> Arsipkan</button>
                        </form>

                        <form method="POST" action="{{ route('admin.assessment-admin.minutes.revise', $minute->id) }}" class="border rounded-3 p-2">
                            @csrf
                            <label class="form-label small fw-semibold" for="revision-reason">Alasan Revisi (wajib)</label>
                            <textarea id="revision-reason" name="revision_reason" class="form-control mb-2" rows="2" minlength="{{ (int) config('sim_serti.assessment_admin.minutes_min_reason_length', 5) }}" maxlength="2000" required>{{ old('revision_reason') }}</textarea>
                            <button type="submit" class="btn btn-warning btn-sm"><i class="bi bi-arrow-repeat me-1"></i> Buat Revisi Versi Baru</button>
                            <div class="form-text">Revisi dibuat sebagai draf baru. Versi lama tetap berlaku sampai revisi difinalisasi.</div>
                        </form>
                    @endif

                    @if (! $canReview && ! $canFinalize)
                        <div class="small text-muted">Peran Anda hanya dapat melihat dan mencetak berita acara sesuai lingkup.</div>
                    @endif
                    <div class="small text-muted"><i class="bi bi-info-circle me-1"></i> Mencetak draf tidak memfinalisasi dan tidak memberi nomor. Mencetak versi final hanya menambah riwayat cetak.</div>
                </div>
            </div>

            <div class="card sim-card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-diagram-3 me-1"></i> Rantai Revisi</div>
                <div class="list-group list-group-flush">
                    @if ($minute->revisionOf)
                        <div class="list-group-item small">
                            <div class="text-muted">Revisi dari:</div>
                            <a href="{{ route('admin.assessment-admin.minutes.show', $minute->revisionOf->id) }}">
                                Versi {{ $minute->revisionOf->version }} &middot; {{ $minute->revisionOf->minutes_number ?: 'DRAFT' }} &middot; {{ $minute->revisionOf->status->label() }}
                            </a>
                        </div>
                    @endif
                    @forelse ($minute->revisions as $revision)
                        <div class="list-group-item small">
                            <a href="{{ route('admin.assessment-admin.minutes.show', $revision->id) }}">
                                Versi {{ $revision->version }} &middot; {{ $revision->minutes_number ?: 'DRAFT' }} &middot; {{ $revision->status->label() }}
                            </a>
                            <div class="text-muted">{{ $revision->revision_reason ?: '-' }}</div>
                        </div>
                    @empty
                        @if (! $minute->revisionOf)
                            <div class="list-group-item text-muted small">Belum ada revisi.</div>
                        @endif
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-8">
            <div class="card sim-card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-people me-1"></i> Snapshot Kehadiran Asesi</div>
                <div class="card-body pb-0">
                    <div class="row g-2 mb-3">
                        @foreach ([
                            'Terdaftar' => $minute->registered_count,
                            'Hadir' => $minute->present_count,
                            'Terlambat' => $minute->late_count,
                            'Tidak Hadir' => $minute->absent_count,
                            'Izin' => $minute->excused_count,
                            'Belum Konfirmasi' => $minute->unconfirmed_count,
                        ] as $label => $count)
                            <div class="col-4 col-md-2">
                                <div class="border rounded-3 p-2 bg-body-tertiary text-center">
                                    <div class="small text-muted">{{ $label }}</div>
                                    <div class="fw-semibold">{{ $count }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="table-light"><tr><th>No</th><th>Nama Asesi</th><th>No Pendaftaran</th><th>Status</th><th>Check-in</th><th>Check-out</th><th>Catatan</th></tr></thead>
                        <tbody>
                            @forelse ($participants as $index => $row)
                                <tr>
                                    <td class="small">{{ $index + 1 }}</td>
                                    <td class="small">{{ $row['applicant'] ?? '-' }}</td>
                                    <td class="small">{{ $row['registration'] ?? '-' }}</td>
                                    <td class="small">{{ $row['status'] ?? '-' }}</td>
                                    <td class="small">{{ $row['check_in'] ?? '-' }}</td>
                                    <td class="small">{{ $row['check_out'] ?? '-' }}</td>
                                    <td class="small">{{ $row['notes'] ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted py-3">Tidak ada peserta pada snapshot.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card sim-card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-person-badge me-1"></i> Snapshot Asesor Bertugas</div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="table-light"><tr><th>No</th><th>Nama Asesor</th><th>No Registrasi</th><th>Peran</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse ($assessors as $index => $row)
                                <tr>
                                    <td class="small">{{ $index + 1 }}</td>
                                    <td class="small">{{ $row['name'] ?? '-' }}</td>
                                    <td class="small">{{ $row['registration'] ?? '-' }}</td>
                                    <td class="small">{{ $row['role'] ?? '-' }}</td>
                                    <td class="small">{{ $row['status'] ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">Tidak ada asesor pada snapshot.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card sim-card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-journal-text me-1"></i> Catatan Pelaksanaan</div>
                <div class="card-body">
                    <table class="table table-sm mb-0">
                        <tbody>
                            <tr><th style="width: 26%;">Ringkasan</th><td>{{ $minute->summary ?: '-' }}</td></tr>
                            <tr><th>Hambatan</th><td>{{ $minute->obstacles ?: '-' }}</td></tr>
                            <tr><th>Catatan Khusus</th><td>{{ $minute->special_notes ?: '-' }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card sim-card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-clock-history me-1"></i> Riwayat Dokumen Registri</div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="table-light"><tr><th>Waktu</th><th>Aksi</th><th>Status</th><th>Versi</th><th>Oleh</th><th>Alasan</th></tr></thead>
                        <tbody>
                            @forelse ($document->histories as $history)
                                <tr>
                                    <td class="small">{{ $history->created_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') }}</td>
                                    <td class="small fw-semibold">{{ $history->action }}</td>
                                    <td class="small">{{ $history->from_status ?: '-' }} &rarr; {{ $history->to_status ?: '-' }}</td>
                                    <td class="small">{{ $history->version ?? '-' }}</td>
                                    <td class="small">{{ $history->actor?->name ?? '-' }}</td>
                                    <td class="small">{{ $history->reason ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-3">Belum ada riwayat.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card sim-card">
                <div class="card-header fw-semibold"><i class="bi bi-printer me-1"></i> Riwayat Cetak</div>
                <div class="list-group list-group-flush">
                    @forelse ($document->printLogs as $log)
                        <div class="list-group-item small d-flex justify-content-between gap-2">
                            <span>{{ strtoupper($log->action) }} ({{ $log->format }}) oleh {{ $log->printer?->name ?? '-' }} &middot; Nomor {{ $log->document_number ?: 'DRAFT' }}</span>
                            <span class="text-muted">{{ $log->created_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB</span>
                        </div>
                    @empty
                        <div class="list-group-item text-muted small">Belum ada riwayat cetak.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
