@extends('layouts.app')

@section('title', 'Laporan Hasil Asesmen')

@php
    $execution = $result->execution;
    $registration = $result->registration;
    $applicant = $registration?->applicant ?? $execution?->applicant;
    $detailsByUnit = $result->details
        ->sortBy([
            fn ($a, $b) => ($a->unit?->sort_order ?? 0) <=> ($b->unit?->sort_order ?? 0),
            fn ($a, $b) => ($a->element?->sort_order ?? 0) <=> ($b->element?->sort_order ?? 0),
            fn ($a, $b) => ($a->performanceCriterion?->sort_order ?? 0) <=> ($b->performanceCriterion?->sort_order ?? 0),
        ])
        ->groupBy('competency_unit_id');
    $methods = [
        'observation' => 'Observasi',
        'interview' => 'Wawancara',
        'written_test' => 'Tes Tertulis',
        'practical_test' => 'Tes Praktik',
        'portfolio' => 'Portofolio',
        'demonstration' => 'Demonstrasi',
        'other' => 'Lainnya',
    ];
@endphp

@section('page-header')
    <x-page-header :title="'Laporan '.($result->result_number ?? '-')" :subtitle="($applicant?->name ?? '-').' &middot; '.($result->scheme?->name ?? '-')">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Hasil Asesmen', 'url' => $isAsesi ? route('assessment-results.index') : route('assessment-results.index')],
                ['label' => $result->result_number ?? 'Laporan'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @if ($can['print'])
                <a href="{{ route('assessment-results.print', $result) }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i> Cetak</a>
                <a href="{{ route('assessment-results.pdf', $result) }}" target="_blank" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf me-1"></i> PDF</a>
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

    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-semibold">Kelengkapan Penilaian KUK</span>
                        <span class="fw-semibold">{{ $completeness['percentage'] }}%</span>
                    </div>
                    <div class="progress mb-3" role="progressbar" aria-valuenow="{{ $completeness['percentage'] }}" aria-valuemin="0" aria-valuemax="100" style="height: 10px;">
                        <div class="progress-bar bg-{{ $completeness['ready'] ? 'success' : 'primary' }}" style="width: {{ $completeness['percentage'] }}%"></div>
                    </div>
                    <div class="row g-2 small">
                        <div class="col-6 col-md-3"><div class="text-muted">Total KUK</div><div class="fw-semibold">{{ $completeness['total'] }}</div></div>
                        <div class="col-6 col-md-3"><div class="text-muted">Sudah Dinilai</div><div class="fw-semibold">{{ $completeness['assessed'] }}</div></div>
                        <div class="col-6 col-md-3"><div class="text-muted">Kompeten</div><div class="fw-semibold text-success">{{ $completeness['competent'] }}</div></div>
                        <div class="col-6 col-md-3"><div class="text-muted">Belum Kompeten</div><div class="fw-semibold text-danger">{{ $completeness['not_yet_competent'] }}</div></div>
                    </div>
                    @if (! $completeness['ready'] && $can['submit'])
                        <div class="alert alert-warning small mt-3 mb-0">
                            <div class="fw-semibold">Belum dapat diajukan:</div>
                            <ul class="mb-0 ps-3">
                                @foreach ($completeness['reasons'] as $reason)
                                    <li>{{ $reason }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card sim-card h-100">
                <div class="card-body small">
                    <div class="d-flex justify-content-between mb-1"><span class="text-muted">Status laporan</span><span class="badge text-bg-{{ $result->result_status?->badgeClass() ?? 'secondary' }}">{{ $result->result_status?->label() ?? '-' }}</span></div>
                    <div class="d-flex justify-content-between mb-1"><span class="text-muted">Rekomendasi</span><span class="badge text-bg-{{ $result->assessor_recommendation?->badgeClass() ?? 'secondary' }}">{{ $result->assessor_recommendation?->label() ?? '-' }}</span></div>
                    <div class="d-flex justify-content-between mb-1"><span class="text-muted">Versi laporan</span><span>{{ $result->version_number }}</span></div>
                    <div class="d-flex justify-content-between mb-1"><span class="text-muted">Diajukan</span><span>{{ $result->submitted_at?->format('d-m-Y H:i') ?? '-' }}</span></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Direview</span><span>{{ $result->reviewed_at?->format('d-m-Y H:i') ?? '-' }}</span></div>
                    @if ($result->returned_reason && $can['internalNotes'])
                        <div class="alert alert-warning small mt-2 mb-0"><strong>Alasan pengembalian:</strong> {{ $result->returned_reason }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <ul class="nav nav-tabs mt-3" role="tablist">
        @foreach ([
            'ringkasan' => 'Ringkasan', 'asesi' => 'Profil Asesi', 'skema' => 'Skema Sertifikasi',
            'unit' => 'Unit Kompetensi', 'kuk' => 'Hasil Penilaian KUK', 'bukti' => 'Bukti Asesmen',
            'justifikasi' => 'Justifikasi Asesor', 'rekomendasi' => 'Rekomendasi', 'riwayat' => 'Riwayat Perubahan',
        ] as $key => $label)
            <li class="nav-item"><a class="nav-link {{ $loop->first ? 'active' : '' }}" data-bs-toggle="tab" href="#tab-{{ $key }}">{{ $label }}</a></li>
        @endforeach
    </ul>

    <div class="tab-content border border-top-0 p-3 bg-white">
        <div class="tab-pane fade show active" id="tab-ringkasan">
            <div class="row g-3 small">
                <div class="col-md-6"><div class="text-muted">Nomor Laporan</div><div class="fw-semibold font-monospace">{{ $result->result_number ?? '-' }}</div></div>
                <div class="col-md-6"><div class="text-muted">Nomor Pelaksanaan</div><div class="fw-semibold font-monospace">{{ $execution?->execution_number ?? '-' }}</div></div>
                <div class="col-md-6"><div class="text-muted">Nomor Pendaftaran</div><div class="fw-semibold font-monospace">{{ $registration?->registration_number ?? '-' }}</div></div>
                <div class="col-md-6"><div class="text-muted">Tanggal Asesmen</div><div class="fw-semibold">{{ $execution?->schedule?->assessment_date?->format('d-m-Y') ?? '-' }}</div></div>
                <div class="col-md-6"><div class="text-muted">TUK</div><div class="fw-semibold">{{ $execution?->schedule?->tuk?->name ?? $registration?->tuk?->name ?? '-' }}</div></div>
                <div class="col-md-6"><div class="text-muted">Mitra</div><div class="fw-semibold">{{ $execution?->schedule?->mitra?->name ?? $registration?->mitra?->name ?? '-' }}</div></div>
                <div class="col-md-6"><div class="text-muted">Asesor Utama</div><div class="fw-semibold">{{ $result->leadAssessor?->user?->name ?? $result->leadAssessor?->name ?? '-' }}</div></div>
                <div class="col-md-6"><div class="text-muted">Versi Skema</div><div class="fw-semibold">{{ $result->schemeVersion?->version ?? $registration?->schemeVersion?->version ?? '-' }}</div></div>
                <div class="col-12"><div class="text-muted">Ringkasan Hasil Asesmen</div><div>{{ $result->summary ?: '-' }}</div></div>
                @if ($can['internalNotes'])
                    <div class="col-12"><div class="text-muted">Catatan Internal Asesor</div><div>{{ $result->recommendation_notes ?: '-' }}</div></div>
                @endif
            </div>
        </div>

        <div class="tab-pane fade" id="tab-asesi">
            <div class="row g-3 small">
                <div class="col-md-6"><div class="text-muted">Nama</div><div class="fw-semibold">{{ $applicant?->name ?? '-' }}</div></div>
                <div class="col-md-6"><div class="text-muted">NIK</div><div class="fw-semibold">{{ $applicant?->nik ? substr($applicant->nik, 0, 4).'****'.substr($applicant->nik, -2) : '-' }}</div></div>
                <div class="col-md-6"><div class="text-muted">Email</div><div class="fw-semibold">{{ $applicant?->email ?? '-' }}</div></div>
                <div class="col-md-6"><div class="text-muted">Telepon</div><div class="fw-semibold">{{ $applicant?->phone ?? '-' }}</div></div>
            </div>
        </div>

        <div class="tab-pane fade" id="tab-skema">
            <div class="row g-3 small">
                <div class="col-md-6"><div class="text-muted">Skema</div><div class="fw-semibold">{{ $result->scheme?->name ?? '-' }}</div></div>
                <div class="col-md-6"><div class="text-muted">Kode</div><div class="fw-semibold font-monospace">{{ $result->scheme?->code ?? '-' }}</div></div>
                <div class="col-md-6"><div class="text-muted">Versi</div><div class="fw-semibold">{{ $result->schemeVersion?->version ?? '-' }}</div></div>
                <div class="col-12"><div class="text-muted">Deskripsi</div><div>{{ $result->scheme?->description ?? '-' }}</div></div>
            </div>
        </div>

        <div class="tab-pane fade" id="tab-unit">
            <div class="small">
                @foreach ($detailsByUnit as $unitId => $details)
                    @php($unit = $details->first()?->unit)
                    <div class="border rounded p-2 mb-2">
                        <div class="fw-semibold">{{ $unit?->code }} &middot; {{ $unit?->title }}</div>
                        <div class="text-muted">{{ $unit?->description }}</div>
                        <div class="mt-1">Jumlah KUK: {{ $details->count() }}</div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="tab-pane fade" id="tab-kuk">
            <form method="POST" action="{{ route('assessment-results.details.save', $result) }}">
                @csrf
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div class="small text-muted">Nilai setiap KUK sebagai Kompeten (K) atau Belum Kompeten (BK). Justifikasi wajib diisi untuk KUK yang dinilai.</div>
                    @if ($can['update'])
                        <button class="btn btn-sm btn-primary"><i class="bi bi-save me-1"></i> Simpan Draf Penilaian</button>
                    @endif
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 3%;">No.</th>
                                <th style="width: 13%;">Unit / Elemen</th>
                                <th style="width: 15%;">Kode KUK</th>
                                <th style="width: 20%;">Kriteria Unjuk Kerja</th>
                                <th style="width: 12%;">Bukti</th>
                                <th style="width: 10%;">Metode</th>
                                <th style="width: 9%;">Hasil</th>
                                <th style="width: 18%;">Justifikasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($result->details as $index => $detail)
                                <tr>
                                    <td class="text-center">{{ $index + 1 }}</td>
                                    <td class="small">
                                        <div class="fw-semibold">{{ $detail->unit?->code }}</div>
                                        <div class="text-muted">{{ $detail->element?->code }}</div>
                                    </td>
                                    <td class="small font-monospace">{{ $detail->performanceCriterion?->code ?? '-' }}</td>
                                    <td class="small">{{ $detail->performanceCriterion?->description ?? '-' }}</td>
                                    <td class="small">
                                        @forelse ($detail->evidences as $link)
                                            <div class="mb-1">
                                                <span class="badge text-bg-light border text-dark">{{ $link->evidence?->evidence_number ?? 'Bukti' }}</span>
                                                <div class="text-muted">{{ $link->relevance_notes }}</div>
                                                @if ($can['linkEvidence'])
                                                    <form method="POST" action="{{ route('assessment-results.evidences.unlink', [$result, $detail, $link->assessment_evidence_id]) }}" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button class="btn btn-link btn-sm text-danger p-0">Lepas</button>
                                                    </form>
                                                @endif
                                            </div>
                                        @empty
                                            <span class="text-muted">Belum dikaitkan</span>
                                        @endforelse
                                        @if ($can['linkEvidence'])
                                            <button type="button" class="btn btn-outline-secondary btn-sm mt-1" data-bs-toggle="modal" data-bs-target="#linkEvidenceModal" data-detail-id="{{ $detail->id }}">Kaitkan bukti</button>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($can['update'])
                                            <input type="hidden" name="details[{{ $detail->id }}][detail_id]" value="{{ $detail->id }}">
                                            <select name="details[{{ $detail->id }}][assessment_method]" class="form-select form-select-sm">
                                                <option value="">-</option>
                                                @foreach ($methods as $value => $label)
                                                    <option value="{{ $value }}" @selected($detail->assessment_method === $value)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        @else
                                            {{ $methods[$detail->assessment_method] ?? ($detail->assessment_method ?: '-') }}
                                        @endif
                                    </td>
                                    <td>
                                        @if ($can['update'])
                                            <select name="details[{{ $detail->id }}][result]" class="form-select form-select-sm">
                                                @foreach ([\App\Enums\CompetencyResult::NotAssessed, \App\Enums\CompetencyResult::Competent, \App\Enums\CompetencyResult::NotYetCompetent] as $option)
                                                    <option value="{{ $option->value }}" @selected($detail->result === $option)>{{ $option->label() }}</option>
                                                @endforeach
                                            </select>
                                        @else
                                            <span class="badge text-bg-{{ $detail->result?->badgeClass() ?? 'secondary' }}">{{ $detail->result?->label() ?? '-' }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($can['update'])
                                            <textarea name="details[{{ $detail->id }}][justification]" rows="2" class="form-control form-control-sm" placeholder="Justifikasi minimal 10 karakter">{{ $detail->justification }}</textarea>
                                            <textarea name="details[{{ $detail->id }}][evidence_summary]" rows="1" class="form-control form-control-sm mt-1" placeholder="Ringkasan bukti">{{ $detail->evidence_summary }}</textarea>
                                            @if ($can['internalNotes'])
                                                <textarea name="details[{{ $detail->id }}][assessor_notes]" rows="1" class="form-control form-control-sm mt-1" placeholder="Catatan internal">{{ $detail->assessor_notes }}</textarea>
                                            @endif
                                        @else
                                            <div>{{ $detail->justification ?: '-' }}</div>
                                            @if ($detail->evidence_summary)
                                                <div class="text-muted">Bukti: {{ $detail->evidence_summary }}</div>
                                            @endif
                                            @if ($can['internalNotes'] && $detail->assessor_notes)
                                                <div class="text-muted">Catatan: {{ $detail->assessor_notes }}</div>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center text-muted py-4">Belum ada KUK pada laporan ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($can['update'])
                    <div class="text-end">
                        <button class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Draf Penilaian</button>
                    </div>
                @endif
            </form>
        </div>

        <div class="tab-pane fade" id="tab-bukti">
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead>
                        <tr><th>Nomor</th><th>Judul</th><th>Jenis</th><th>Unit / KUK</th><th>Verifikasi</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($evidenceOptions as $evidence)
                            <tr>
                                <td class="font-monospace small">{{ $evidence->evidence_number ?? '-' }}</td>
                                <td class="small">{{ $evidence->title ?? '-' }}</td>
                                <td class="small">{{ $evidence->evidence_type ?? $evidence->type ?? '-' }}</td>
                                <td class="small">{{ $evidence->unit?->code ?? '-' }} / {{ $evidence->performanceCriterion?->code ?? '-' }}</td>
                                <td class="small">{{ $evidence->verification_status ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada bukti asesmen.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade" id="tab-justifikasi">
            <div class="small">
                @forelse ($result->details as $detail)
                    @if (filled($detail->justification) || filled($detail->assessor_notes))
                        <div class="border-bottom py-2">
                            <div class="fw-semibold">{{ $detail->unit?->code }} / {{ $detail->performanceCriterion?->code }} - {{ $detail->performanceCriterion?->description }}</div>
                            <div>Justifikasi: {{ $detail->justification ?: '-' }}</div>
                            @if ($can['internalNotes'])
                                <div class="text-muted">Catatan internal: {{ $detail->assessor_notes ?: '-' }}</div>
                            @endif
                        </div>
                    @endif
                @empty
                    <div class="text-muted">Belum ada justifikasi.</div>
                @endforelse
            </div>
        </div>

        <div class="tab-pane fade" id="tab-rekomendasi">
            <div class="row g-3">
                <div class="col-lg-7">
                    <div class="card border-0 bg-light h-100">
                        <div class="card-body small">
                            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Rekomendasi Asesor</span><span class="badge text-bg-{{ $result->assessor_recommendation?->badgeClass() ?? 'secondary' }}">{{ $result->assessor_recommendation?->label() ?? '-' }}</span></div>
                            <div class="mb-2"><div class="text-muted">Ringkasan Hasil</div><div>{{ $result->summary ?: '-' }}</div></div>
                            <div class="mb-2"><div class="text-muted">Justifikasi Profesional</div><div>{{ $result->recommendation_notes ?: '-' }}</div></div>
                            <div class="mb-2"><div class="text-muted">Catatan Khusus</div><div>{{ $result->special_notes ?: '-' }}</div></div>
                            <div class="mb-2"><div class="text-muted">Asesor Penanggung Jawab</div><div>{{ $result->leadAssessor?->user?->name ?? $result->leadAssessor?->name ?? '-' }}</div></div>
                            <div class="alert alert-info mb-0"><i class="bi bi-info-circle me-1"></i> Rekomendasi asesor bukan keputusan sertifikasi final. Keputusan dan penerbitan sertifikat berada pada tahap Sprint 19.</div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5">
                    @if ($can['submit'])
                        <form method="POST" action="{{ route('assessment-results.submit', $result) }}" onsubmit="return confirm('Ajukan laporan hasil asesmen? Setelah diajukan, penilaian akan dikunci sampai ada pengembalian resmi.');">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Rekomendasi</label>
                                <select name="recommendation" class="form-select" required>
                                    <option value="">Pilih rekomendasi</option>
                                    <option value="competent" @selected($result->assessor_recommendation?->value === 'competent')>Kompeten (K)</option>
                                    <option value="not_yet_competent" @selected($result->assessor_recommendation?->value === 'not_yet_competent')>Belum Kompeten (BK)</option>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Ringkasan Hasil Asesmen</label>
                                <textarea name="summary" rows="3" class="form-control" required minlength="20">{{ $result->summary }}</textarea>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Justifikasi Profesional Asesor</label>
                                <textarea name="justification" rows="4" class="form-control" required minlength="20">{{ $result->recommendation_notes }}</textarea>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Catatan Khusus (opsional)</label>
                                <textarea name="special_notes" rows="2" class="form-control"></textarea>
                            </div>
                            <button class="btn btn-success w-100" @disabled(! $completeness['ready'])><i class="bi bi-send-check me-1"></i> Ajukan Laporan Hasil Asesmen</button>
                            @if (! $completeness['ready'])
                                <div class="small text-muted mt-2">Lengkapi seluruh KUK dan justifikasi sebelum mengajukan.</div>
                            @endif
                        </form>
                    @elseif ($can['review'] || $can['return'] || $can['close'])
                        <div class="card border-0 bg-light">
                            <div class="card-body">
                                @if ($can['review'])
                                    <form method="POST" action="{{ route('assessment-results.review.accept', $result) }}" class="mb-2">
                                        @csrf
                                        <label class="form-label small fw-semibold">Catatan review (opsional)</label>
                                        <textarea name="review_notes" rows="2" class="form-control mb-2"></textarea>
                                        <button class="btn btn-success w-100"><i class="bi bi-check2-circle me-1"></i> Terima Administratif</button>
                                    </form>
                                @endif
                                @if ($can['return'])
                                    <form method="POST" action="{{ route('assessment-results.review.return', $result) }}" class="mb-2">
                                        @csrf
                                        <label class="form-label small fw-semibold">Alasan pengembalian</label>
                                        <textarea name="reason" rows="2" class="form-control mb-2" required minlength="10"></textarea>
                                        <button class="btn btn-warning w-100"><i class="bi bi-arrow-return-left me-1"></i> Kembalikan untuk Perbaikan</button>
                                    </form>
                                @endif
                                @if ($can['close'])
                                    <form method="POST" action="{{ route('assessment-results.review.close', $result) }}">
                                        @csrf
                                        <label class="form-label small fw-semibold">Catatan penutupan (opsional)</label>
                                        <textarea name="review_notes" rows="2" class="form-control mb-2"></textarea>
                                        <button class="btn btn-dark w-100"><i class="bi bi-lock me-1"></i> Tutup Laporan</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="alert alert-secondary small mb-0">Tidak ada tindakan yang tersedia untuk peran Anda pada status ini.</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="tab-riwayat">
            @if ($can['history'])
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Waktu</th><th>Aksi</th><th>Status</th><th>Rekomendasi</th><th>Oleh</th><th>Catatan</th></tr></thead>
                        <tbody>
                            @forelse ($result->histories as $history)
                                <tr>
                                    <td class="small">{{ $history->changed_at?->format('d-m-Y H:i') ?? $history->created_at?->format('d-m-Y H:i') }}</td>
                                    <td class="small">{{ $history->action }}</td>
                                    <td class="small">{{ $history->previous_status ?? '-' }} &rarr; {{ $history->new_status ?? '-' }}</td>
                                    <td class="small">{{ $history->previous_recommendation ?? '-' }} &rarr; {{ $history->new_recommendation ?? '-' }}</td>
                                    <td class="small">{{ $history->actor?->name ?? 'Sistem' }}</td>
                                    <td class="small">{{ $history->notes }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada riwayat.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                <div class="alert alert-secondary small mb-0">Riwayat internal tidak ditampilkan untuk peran Anda.</div>
            @endif
        </div>
    </div>

    @if ($can['linkEvidence'])
        <div class="modal fade" id="linkEvidenceModal" tabindex="-1" aria-labelledby="linkEvidenceModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('assessment-results.evidences.link', $result) }}" class="modal-content">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="linkEvidenceModalLabel">Kaitkan Bukti Asesmen</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Bukti Asesmen</label>
                            <select name="assessment_evidence_id" class="form-select" required>
                                <option value="">Pilih bukti</option>
                                @foreach ($evidenceOptions as $evidence)
                                    <option value="{{ $evidence->id }}">{{ $evidence->evidence_number ?? 'Bukti' }} - {{ $evidence->title ?? '-' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">KUK Terkait</label>
                            <select name="detail_ids[]" id="linkDetailSelect" class="form-select" multiple size="6" required>
                                @foreach ($result->details as $detail)
                                    <option value="{{ $detail->id }}">{{ $detail->performanceCriterion?->code }} - {{ \Illuminate\Support\Str::limit($detail->performanceCriterion?->description, 70) }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Gunakan Ctrl/Cmd untuk memilih lebih dari satu KUK.</div>
                        </div>
                        <div>
                            <label class="form-label small fw-semibold">Catatan Relevansi</label>
                            <textarea name="relevance_notes" rows="2" class="form-control"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button class="btn btn-primary">Kaitkan Bukti</button>
                    </div>
                </form>
            </div>
        </div>
        @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const modal = document.getElementById('linkEvidenceModal');
                    if (!modal) return;
                    modal.addEventListener('show.bs.modal', function (event) {
                        const detailId = event.relatedTarget?.getAttribute('data-detail-id');
                        const select = document.getElementById('linkDetailSelect');
                        if (!detailId || !select) return;
                        Array.from(select.options).forEach(function (option) {
                            option.selected = option.value === detailId;
                        });
                    });
                });
            </script>
        @endpush
    @endif
@endsection
