@extends('layouts.app')

@section('title', 'Detail Pelaksanaan Asesmen')

@section('page-header')
    <x-page-header :title="'Pelaksanaan '.$execution->execution_number" :subtitle="($execution->applicant?->name ?? '-').' · '.($execution->scheme?->name ?? '-')">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Pelaksanaan Asesmen', 'url' => route('assessment-executions.index')],
                ['label' => $execution->execution_number],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('assessment-executions.print', $execution) }}" class="btn btn-outline-secondary" target="_blank"><i class="bi bi-printer me-1"></i> Cetak</a>
            @if ($can['start'] && in_array($execution->status, [\App\Enums\AssessmentStatus::NotStarted, \App\Enums\AssessmentStatus::Preparation], true))
                <form method="POST" action="{{ route('assessment-executions.start', $execution) }}" class="d-inline">
                    @csrf
                    <button class="btn btn-primary"><i class="bi bi-play-fill me-1"></i> Mulai Pelaksanaan</button>
                </form>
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

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card sim-card mb-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-semibold">Kemajuan Dokumentasi</span>
                        <span class="fw-semibold">{{ $completeness['percentage'] }}%</span>
                    </div>
                    <div class="progress" role="progressbar" aria-valuenow="{{ $completeness['percentage'] }}" aria-valuemin="0" aria-valuemax="100" style="height: 10px;">
                        <div class="progress-bar bg-{{ $completeness['ready'] ? 'success' : 'primary' }}" style="width: {{ $completeness['percentage'] }}%"></div>
                    </div>
                    <div class="row g-2 mt-2 small">
                        @foreach ($completeness['items'] as $item)
                            <div class="col-12 col-md-6 d-flex justify-content-between border-bottom py-1">
                                <span><i class="bi {{ $item['done'] ? 'bi-check-circle-fill text-success' : 'bi-circle text-muted' }} me-1"></i> {{ $item['label'] }}</span>
                                <span class="text-muted">{{ $item['detail'] }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="small text-muted mt-2">Persentase ini hanya menunjukkan kelengkapan dokumentasi, bukan persentase kompetensi asesi.</div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card sim-card mb-3">
                <div class="card-body small">
                    <div class="d-flex justify-content-between mb-1"><span class="text-muted">Status pelaksanaan</span><span class="badge text-bg-{{ $execution->status?->badgeClass() ?? 'secondary' }}">{{ $execution->status?->label() ?? '-' }}</span></div>
                    <div class="d-flex justify-content-between mb-1"><span class="text-muted">Status dokumentasi</span><span class="badge text-bg-{{ $execution->documentation_status?->badgeClass() ?? 'secondary' }}">{{ $execution->documentation_status?->label() ?? '-' }}</span></div>
                    <div class="d-flex justify-content-between mb-1"><span class="text-muted">Dimulai</span><span>{{ $execution->started_at?->format('d-m-Y H:i') ?? '-' }}</span></div>
                    <div class="d-flex justify-content-between mb-1"><span class="text-muted">Diserahkan</span><span>{{ $execution->documentation_submitted_at?->format('d-m-Y H:i') ?? '-' }}</span></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Perbaikan</span><span>{{ $execution->correction_count }} kali</span></div>
                </div>
            </div>

            @if ($can['submit'])
                <div class="card sim-card">
                    <div class="card-body">
                        <form method="POST" action="{{ route('assessment-executions.submit', $execution) }}">
                            @csrf
                            <button class="btn btn-success w-100" @disabled(! $completeness['ready'])>
                                <i class="bi bi-send-check me-1"></i> Serahkan Dokumentasi
                            </button>
                        </form>
                        @if (! $completeness['ready'])
                            <div class="small text-muted mt-2">
                                <div class="fw-semibold">Belum lengkap:</div>
                                <ul class="mb-0 ps-3">
                                    @foreach ($completeness['reasons'] as $reason)
                                        <li>{{ $reason }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            @if ($can['review'] || $can['return'])
                <div class="card sim-card mt-3">
                    <div class="card-header">Pemeriksaan Dokumentasi</div>
                    <div class="card-body">
                        @if ($can['review'] && $execution->status === \App\Enums\AssessmentStatus::Submitted)
                            <form method="POST" action="{{ route('assessment-executions.accept', $execution) }}" class="mb-2">
                                @csrf
                                <button class="btn btn-success w-100"><i class="bi bi-check2-circle me-1"></i> Terima Administratif</button>
                            </form>
                        @endif
                        @if ($can['return'])
                            <form method="POST" action="{{ route('assessment-executions.return', $execution) }}">
                                @csrf
                                <label class="form-label small fw-semibold">Alasan pengembalian</label>
                                <textarea name="reason" rows="2" class="form-control mb-2" required minlength="10"></textarea>
                                <button class="btn btn-warning w-100"><i class="bi bi-arrow-return-left me-1"></i> Kembalikan untuk Perbaikan</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>

    <ul class="nav nav-tabs mt-4" role="tablist">
        @foreach ([
            'ringkasan' => 'Ringkasan', 'asesi' => 'Data Asesi', 'pendaftaran' => 'Pendaftaran',
            'apl01' => 'APL-01', 'apl02' => 'APL-02', 'rencana' => 'Rencana Asesmen',
            'instrumen' => 'Instrumen', 'kuk' => 'Unit & KUK', 'bukti' => 'Bukti',
            'observasi' => 'Observasi', 'catatan' => 'Catatan', 'riwayat' => 'Riwayat',
        ] as $key => $label)
            <li class="nav-item"><a class="nav-link {{ $loop->first ? 'active' : '' }}" data-bs-toggle="tab" href="#tab-{{ $key }}">{{ $label }}</a></li>
        @endforeach
    </ul>

    <div class="tab-content border border-top-0 p-3 bg-white">
        <div class="tab-pane fade show active" id="tab-ringkasan">
            <div class="row g-3 small">
                <div class="col-md-6"><div class="text-muted">Nomor Pelaksanaan</div><div class="fw-semibold font-monospace">{{ $execution->execution_number }}</div></div>
                <div class="col-md-6"><div class="text-muted">Skema / Versi</div><div class="fw-semibold">{{ $execution->scheme_snapshot['scheme_name'] ?? $execution->scheme?->name ?? '-' }} / {{ $execution->scheme_snapshot['scheme_version'] ?? '-' }}</div></div>
                <div class="col-md-6"><div class="text-muted">Mitra</div><div class="fw-semibold">{{ $execution->scheme_snapshot['mitra_name'] ?? $execution->schedule?->mitra?->name ?? '-' }}</div></div>
                <div class="col-md-6"><div class="text-muted">TUK</div><div class="fw-semibold">{{ $execution->scheme_snapshot['tuk_name'] ?? $execution->schedule?->tuk?->name ?? '-' }}</div></div>
                <div class="col-md-6"><div class="text-muted">Tanggal Asesmen</div><div class="fw-semibold">{{ $execution->schedule?->assessment_date?->format('d-m-Y') ?? '-' }}</div></div>
                <div class="col-md-6"><div class="text-muted">Asesor Utama</div><div class="fw-semibold">{{ $execution->leadAssessor?->user?->name ?? '-' }}</div></div>
                <div class="col-12"><div class="text-muted">Catatan</div><div>{{ $execution->notes ?: '-' }}</div></div>
            </div>
            @if ($execution->return_reason)
                <div class="alert alert-warning small mt-3 mb-0"><strong>Alasan pengembalian terakhir:</strong> {{ $execution->return_reason }}</div>
            @endif
        </div>

        <div class="tab-pane fade" id="tab-asesi">
            <div class="row g-3 small">
                @php($applicant = $execution->applicant)
                <div class="col-md-6"><div class="text-muted">Nama</div><div class="fw-semibold">{{ $applicant?->name ?? '-' }}</div></div>
                <div class="col-md-6"><div class="text-muted">NIK</div><div class="fw-semibold">{{ $applicant?->nik ? substr($applicant->nik, 0, 4).'****'.substr($applicant->nik, -2) : '-' }}</div></div>
                <div class="col-md-6"><div class="text-muted">Email</div><div class="fw-semibold">{{ $applicant?->email ?? '-' }}</div></div>
                <div class="col-md-6"><div class="text-muted">Telepon</div><div class="fw-semibold">{{ $applicant?->phone ?? '-' }}</div></div>
            </div>
        </div>

        <div class="tab-pane fade" id="tab-pendaftaran">
            <div class="row g-3 small">
                <div class="col-md-6"><div class="text-muted">Nomor Pendaftaran</div><div class="fw-semibold font-monospace">{{ $execution->registration?->registration_number ?? '-' }}</div></div>
                <div class="col-md-6"><div class="text-muted">Status Pendaftaran</div><div class="fw-semibold">{{ $execution->registration?->status?->label() ?? '-' }}</div></div>
                <div class="col-md-6"><div class="text-muted">Jadwal</div><div class="fw-semibold font-monospace">{{ $execution->schedule?->schedule_number ?? '-' }}</div></div>
            </div>
        </div>

        <div class="tab-pane fade" id="tab-apl01">
            @php($apl01 = $execution->registration?->apl01Form)
            @if ($apl01)
                <div class="row g-3 small">
                    <div class="col-md-6"><div class="text-muted">Status APL-01</div><div class="fw-semibold">{{ $apl01->status?->label() ?? '-' }}</div></div>
                    <div class="col-md-6"><div class="text-muted">Nomor Formulir</div><div class="fw-semibold font-monospace">{{ $apl01->form_number ?? '-' }}</div></div>
                    <div class="col-12"><div class="text-muted">Dokumen</div>
                        @forelse ($apl01->documents as $document)
                            <div><i class="bi bi-file-earmark me-1"></i> {{ $document->original_name ?? $document->document_type?->label() ?? 'Dokumen' }}</div>
                        @empty
                            <span class="text-muted">Tidak ada dokumen.</span>
                        @endforelse
                    </div>
                </div>
            @else
                <p class="text-muted mb-0">APL-01 belum tersedia untuk pendaftaran ini.</p>
            @endif
        </div>

        <div class="tab-pane fade" id="tab-apl02">
            @php($apl02 = $execution->registration?->apl02Form)
            @if ($apl02)
                <div class="row g-3 small">
                    <div class="col-md-6"><div class="text-muted">Status APL-02</div><div class="fw-semibold">{{ $apl02->status?->label() ?? '-' }}</div></div>
                    <div class="col-md-6"><div class="text-muted">Jumlah Pernyataan</div><div class="fw-semibold">{{ $apl02->answers->count() }}</div></div>
                </div>
                <div class="alert alert-info small mt-3 mb-0">APL-02 adalah asesmen mandiri asesi dan bukan keputusan kompetensi final.</div>
            @else
                <p class="text-muted mb-0">APL-02 belum tersedia untuk pendaftaran ini.</p>
            @endif
        </div>

        <div class="tab-pane fade" id="tab-rencana">
            @if ($can['update'])
                <form method="POST" action="{{ route('assessment-executions.plan.save', $execution) }}">
                    @csrf
                    <div class="row g-3 small">
                        <div class="col-12"><label class="form-label">Tujuan asesmen</label><textarea name="objectives" rows="2" class="form-control" required>{{ old('objectives', $execution->plan?->objectives) }}</textarea></div>
                        <div class="col-12"><label class="form-label">Ruang lingkup</label><textarea name="scope" rows="2" class="form-control" required>{{ old('scope', $execution->plan?->scope) }}</textarea></div>
                        <div class="col-md-6"><label class="form-label">Metode</label>
                            <select name="methods[]" class="form-select" multiple required>
                                @foreach ($methods as $value => $label)
                                    <option value="{{ $value }}" @selected(in_array($value, old('methods', $execution->plan?->methods ?? []), true))>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6"><label class="form-label">Instrumen yang digunakan</label><textarea name="instruments" rows="2" class="form-control">{{ old('instruments', $execution->plan?->instruments) }}</textarea></div>
                        <div class="col-md-6"><label class="form-label">Lokasi</label><input name="location" class="form-control" value="{{ old('location', $execution->plan?->location) }}"></div>
                        <div class="col-md-6"><label class="form-label">Waktu pelaksanaan</label><input type="datetime-local" name="scheduled_at" class="form-control" value="{{ old('scheduled_at', $execution->plan?->scheduled_at?->format('Y-m-d\TH:i')) }}"></div>
                        <div class="col-md-6"><label class="form-label">Peralatan dan bahan</label><textarea name="equipment" rows="2" class="form-control">{{ old('equipment', $execution->plan?->equipment) }}</textarea></div>
                        <div class="col-md-6"><label class="form-label">Kebutuhan khusus</label><textarea name="special_needs" rows="2" class="form-control">{{ old('special_needs', $execution->plan?->special_needs) }}</textarea></div>
                        <div class="col-12"><label class="form-label">Catatan persiapan</label><textarea name="notes" rows="2" class="form-control">{{ old('notes', $execution->plan?->notes) }}</textarea></div>
                    </div>
                    <button class="btn btn-primary mt-3"><i class="bi bi-save me-1"></i> Simpan Rencana</button>
                </form>
            @else
                <div class="small">
                    @if ($execution->plan)
                        <div><strong>Tujuan:</strong> {{ $execution->plan->objectives }}</div>
                        <div><strong>Lingkup:</strong> {{ $execution->plan->scope }}</div>
                        <div><strong>Metode:</strong> {{ implode(', ', $execution->plan->methods ?? []) }}</div>
                        <div><strong>Lokasi:</strong> {{ $execution->plan->location ?: '-' }}</div>
                    @else
                        <span class="text-muted">Rencana asesmen belum disusun.</span>
                    @endif
                </div>
            @endif
        </div>

        <div class="tab-pane fade" id="tab-instrumen">
            @forelse ($execution->executionInstruments as $executionInstrument)
                @php($snapshot = $executionInstrument->instrument_snapshot)
                @php($responses = $executionInstrument->responses->keyBy('assessment_instrument_item_id'))
                <div class="card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>{{ $snapshot['title'] ?? $executionInstrument->instrument?->title }} <span class="text-muted small">({{ $snapshot['type_label'] ?? '' }} · v{{ $snapshot['version'] ?? $executionInstrument->instrument_version }})</span></span>
                        <span class="badge text-bg-{{ $executionInstrument->isComplete() ? 'success' : 'secondary' }}">{{ $executionInstrument->isComplete() ? 'Lengkap' : 'Draf' }}</span>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('assessment-executions.instruments.fill', [$execution, $executionInstrument]) }}">
                            @csrf
                            @php($responseIndex = 0)
                            @foreach (($snapshot['sections'] ?? []) as $section)
                                <div class="mb-3">
                                    <div class="fw-semibold">{{ $section['title'] }}</div>
                                    @if (! empty($section['description']))<div class="text-muted small">{{ $section['description'] }}</div>@endif
                                    @foreach (($section['items'] ?? []) as $item)
                                        @php($response = $responses->get($item['id']))
                                        @php($ri = $responseIndex++)
                                        @php($value = old('responses.'.$ri.'.response_value', is_array($response?->response_value ?? null) ? ($response->response_value[0] ?? null) : $response?->response_value))
                                        <div class="mt-2">
                                            <label class="form-label small mb-1">{{ $item['item_code'] }}. {{ $item['question'] }} @if ($item['is_required'])<span class="text-danger">*</span>@endif</label>
                                            @if (! empty($item['instruction']))<div class="text-muted small mb-1">{{ $item['instruction'] }}</div>@endif
                                            <input type="hidden" name="responses[{{ $ri }}][item_id]" value="{{ $item['id'] }}">
                                            @if (in_array($item['response_type'], ['text', 'date', 'number'], true))
                                                <input type="{{ $item['response_type'] === 'text' ? 'text' : $item['response_type'] }}" name="responses[{{ $ri }}][response_value]" class="form-control form-control-sm" value="{{ $value }}" @disabled(! $can['fillInstrument'])>
                                            @elseif ($item['response_type'] === 'yes_no')
                                                <select name="responses[{{ $ri }}][response_value]" class="form-select form-select-sm" @disabled(! $can['fillInstrument'])>
                                                    <option value="">- Pilih -</option>
                                                    <option value="yes" @selected($value === 'yes')>Ya</option>
                                                    <option value="no" @selected($value === 'no')>Tidak</option>
                                                </select>
                                            @elseif (in_array($item['response_type'], ['single_choice'], true))
                                                <select name="responses[{{ $ri }}][response_value]" class="form-select form-select-sm" @disabled(! $can['fillInstrument'])>
                                                    <option value="">- Pilih -</option>
                                                    @foreach (($item['options'] ?? []) as $option)
                                                        <option value="{{ $option }}" @selected($value === $option)>{{ $option }}</option>
                                                    @endforeach
                                                </select>
                                            @elseif (in_array($item['response_type'], ['rating'], true))
                                                <input type="number" step="0.01" name="responses[{{ $ri }}][response_value]" class="form-control form-control-sm" value="{{ $value }}" @disabled(! $can['fillInstrument'])>
                                            @else
                                                <textarea name="responses[{{ $ri }}][response_value]" rows="2" class="form-control form-control-sm" @disabled(! $can['fillInstrument'])>{{ $value }}</textarea>
                                            @endif
                                            <input type="text" name="responses[{{ $ri }}][notes]" class="form-control form-control-sm mt-1" placeholder="Catatan (opsional)" value="{{ $response?->notes }}" @disabled(! $can['fillInstrument'])>
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                            @if ($can['fillInstrument'])
                                <button class="btn btn-sm btn-primary"><i class="bi bi-save me-1"></i> Simpan Draf Instrumen</button>
                            @endif
                        </form>
                    </div>
                </div>
            @empty
                <p class="text-muted mb-0">Belum ada instrumen yang dilampirkan pada pelaksanaan ini.</p>
            @endforelse
        </div>

        <div class="tab-pane fade" id="tab-kuk">
            @forelse ($execution->criteria->groupBy('competency_unit_id') as $unitId => $criteria)
                @php($unit = $criteria->first()->unit)
                <div class="card mb-3">
                    <div class="card-header">{{ $unit?->code }} · {{ $unit?->title }}</div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th>Elemen / KUK</th><th style="width: 170px">Status</th><th>Catatan asesor</th></tr></thead>
                            <tbody>
                                @foreach ($criteria as $criterion)
                                    <tr>
                                        <td class="small">
                                            <div class="text-muted">{{ $criterion->element?->code }} · {{ $criterion->element?->title }}</div>
                                            <div>{{ $criterion->performanceCriterion?->criterion ?? $criterion->performanceCriterion?->description ?? '-' }}</div>
                                        </td>
                                        <td class="small">
                                            @if ($can['update'])
                                                <form method="POST" action="{{ route('assessment-executions.criteria.update', [$execution, $criterion]) }}">
                                                    @csrf
                                                    <select name="assessment_status" class="form-select form-select-sm">
                                                        @foreach ($criterionStatuses as $value => $label)
                                                            <option value="{{ $value }}" @selected($criterion->assessment_status?->value === $value)>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                    <textarea name="assessor_notes" rows="1" class="form-control form-control-sm mt-1" placeholder="Catatan">{{ $criterion->assessor_notes }}</textarea>
                                                    <button class="btn btn-sm btn-outline-primary mt-1">Simpan</button>
                                                </form>
                                            @else
                                                <span class="badge text-bg-{{ $criterion->assessment_status?->badgeClass() ?? 'secondary' }}">{{ $criterion->assessment_status?->label() ?? '-' }}</span>
                                            @endif
                                        </td>
                                        <td class="small">{{ $criterion->assessor_notes ?: ($criterion->observation_notes ?: '-') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <p class="text-muted mb-0">Belum ada unit kompetensi/KUK pada pelaksanaan ini.</p>
            @endforelse
            <div class="alert alert-info small mb-0">Status KUK hanya menunjukkan kondisi pendokumentasian, bukan hasil kompetensi final.</div>
        </div>

        <div class="tab-pane fade" id="tab-bukti">
            @if ($can['createEvidence'])
                <form method="POST" action="{{ route('assessment-executions.evidences.store', $execution) }}" enctype="multipart/form-data" class="row g-2 small mb-3">
                    @csrf
                    <div class="col-md-4"><label class="form-label">Judul bukti</label><input name="title" class="form-control form-control-sm" required></div>
                    <div class="col-md-3"><label class="form-label">Jenis</label>
                        <select name="evidence_type" class="form-select form-select-sm" required>
                            @foreach (\App\Enums\AssessmentEvidenceType::options() as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5"><label class="form-label">Berkas (privat)</label><input type="file" name="file" class="form-control form-control-sm"></div>
                    <div class="col-md-4"><label class="form-label">Unit kompetensi</label>
                        <select name="competency_unit_id" class="form-select form-select-sm">
                            <option value="">-</option>
                            @foreach ($execution->criteria->pluck('unit')->filter()->unique('id') as $unit)
                                <option value="{{ $unit->id }}">{{ $unit->code }} · {{ $unit->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label">Elemen</label>
                        <select name="competency_element_id" class="form-select form-select-sm">
                            <option value="">-</option>
                            @foreach ($execution->criteria->pluck('element')->filter()->unique('id') as $element)
                                <option value="{{ $element->id }}">{{ $element->code }} · {{ $element->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label">KUK</label>
                        <select name="performance_criteria_id" class="form-select form-select-sm">
                            <option value="">-</option>
                            @foreach ($execution->criteria as $criterion)
                                <option value="{{ $criterion->performance_criteria_id }}">{{ $criterion->performanceCriterion?->criterion ?? $criterion->performanceCriterion?->description }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12"><label class="form-label">Deskripsi</label><textarea name="description" rows="1" class="form-control form-control-sm"></textarea></div>
                    <div class="col-12"><button class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i> Tambah Bukti</button></div>
                </form>
            @endif

            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Nomor</th><th>Judul</th><th>Jenis</th><th>KUK</th><th>Status</th><th>Berkas</th></tr></thead>
                    <tbody>
                        @forelse ($execution->evidences as $evidence)
                            <tr>
                                <td class="small font-monospace">{{ $evidence->evidence_number }}</td>
                                <td class="small">{{ $evidence->title }}</td>
                                <td class="small">{{ $evidence->evidence_type?->label() ?? '-' }}</td>
                                <td class="small">{{ $evidence->performanceCriterion?->criterion ?? '-' }}</td>
                                <td class="small"><span class="badge text-bg-{{ $evidence->verification_status?->badgeClass() ?? 'secondary' }}">{{ $evidence->verification_status?->label() ?? '-' }}</span></td>
                                <td class="small">
                                    @if ($evidence->file_path && $can['downloadEvidence'])
                                        <a href="{{ route('assessment-evidences.download', $evidence) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-download"></i></a>
                                    @endif
                                    @if ($can['update'])
                                        <form method="POST" action="{{ route('assessment-evidences.destroy', $evidence) }}" class="d-inline" onsubmit="return confirm('Hapus bukti ini?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-3">Belum ada bukti asesmen.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade" id="tab-observasi">
            @if ($can['createObservation'])
                <form method="POST" action="{{ route('assessment-executions.observations.store', $execution) }}" class="row g-2 small mb-3">
                    @csrf
                    <div class="col-md-3"><label class="form-label">Metode</label>
                        <select name="method" class="form-select form-select-sm" required>
                            @foreach ($methods as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-3"><label class="form-label">Waktu</label><input type="datetime-local" name="observed_at" class="form-control form-control-sm" value="{{ now()->format('Y-m-d\TH:i') }}" required></div>
                    <div class="col-md-3"><label class="form-label">KUK terkait</label>
                        <select name="performance_criteria_id" class="form-select form-select-sm">
                            <option value="">-</option>
                            @foreach ($execution->criteria as $criterion)
                                <option value="{{ $criterion->performance_criteria_id }}">{{ $criterion->performanceCriterion?->criterion ?? $criterion->performanceCriterion?->description }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3"><label class="form-label">Bukti terkait</label>
                        <select name="evidence_id" class="form-select form-select-sm">
                            <option value="">-</option>
                            @foreach ($execution->evidences as $evidence)<option value="{{ $evidence->id }}">{{ $evidence->evidence_number }} · {{ $evidence->title }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label">Aktivitas yang diamati</label><textarea name="activity" rows="2" class="form-control form-control-sm"></textarea></div>
                    <div class="col-md-6"><label class="form-label">Catatan asesor</label><textarea name="notes" rows="2" class="form-control form-control-sm"></textarea></div>
                    <div class="col-md-6"><label class="form-label">Kondisi pelaksanaan</label><textarea name="conditions" rows="2" class="form-control form-control-sm"></textarea></div>
                    <div class="col-md-6"><label class="form-label">Jawaban asesi (jika relevan)</label><textarea name="applicant_response" rows="2" class="form-control form-control-sm"></textarea></div>
                    <div class="col-12"><button class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i> Simpan Catatan</button></div>
                </form>
            @endif

            @forelse ($execution->observations as $observation)
                <div class="border rounded p-2 mb-2 small">
                    <div class="d-flex justify-content-between">
                        <span class="fw-semibold">{{ $observation->method?->label() ?? '-' }} · {{ $observation->observed_at?->format('d-m-Y H:i') }}</span>
                        <span class="text-muted">v{{ $observation->version }} · {{ $observation->creator?->name }}</span>
                    </div>
                    <div>{{ $observation->activity ?: '-' }}</div>
                    @if ($observation->notes)<div class="text-muted">Catatan: {{ $observation->notes }}</div>@endif
                    <div class="text-muted">KUK: {{ $observation->performanceCriterion?->criterion ?? '-' }}</div>
                </div>
            @empty
                <p class="text-muted mb-0">Belum ada catatan observasi.</p>
            @endforelse
        </div>

        <div class="tab-pane fade" id="tab-catatan">
            @if ($can['update'])
                <form method="POST" action="{{ route('assessment-executions.notes.update', $execution) }}">
                    @csrf
                    <textarea name="execution_notes" rows="6" class="form-control" required>{{ old('execution_notes', $execution->execution_notes) }}</textarea>
                    <button class="btn btn-primary mt-2"><i class="bi bi-save me-1"></i> Simpan Catatan</button>
                </form>
            @else
                <p>{{ $execution->execution_notes ?: 'Belum ada catatan pelaksanaan.' }}</p>
            @endif
        </div>

        <div class="tab-pane fade" id="tab-riwayat">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Waktu</th><th>Aksi</th><th>Status</th><th>Pelaku</th><th>Catatan</th></tr></thead>
                    <tbody>
                        @forelse ($execution->histories as $history)
                            <tr class="small">
                                <td>{{ $history->acted_at?->format('d-m-Y H:i') }}</td>
                                <td>{{ $history->action }}</td>
                                <td>{{ $history->old_status ?? '-' }} → {{ $history->new_status ?? '-' }}</td>
                                <td>{{ $history->actor?->name ?? 'Sistem' }}</td>
                                <td>{{ $history->notes }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">Belum ada riwayat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
