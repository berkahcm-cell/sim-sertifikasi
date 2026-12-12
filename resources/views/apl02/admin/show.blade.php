@extends('layouts.app')

@section('title', 'Detail APL-02')

@section('page-header')
    <x-page-header :title="'Formulir '.$form->displayNumber()" subtitle="Periksa kelengkapan asesmen mandiri. Modul ini tidak menetapkan keputusan kompetensi final.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Monitoring APL-02', 'url' => route('apl02.index')],
                ['label' => $form->displayNumber()],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @can('apl02.print', $form)
                <a href="{{ route('apl02.pdf', $form) }}" class="btn btn-outline-primary" target="_blank" rel="noopener">
                    <i class="bi bi-file-earmark-pdf me-1"></i> Cetak PDF
                </a>
            @endcan
            <a href="{{ route('apl02.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @if ($form->review_notes)
        <div class="alert {{ $form->status === \App\Enums\Apl02Status::Rejected ? 'alert-danger' : 'alert-warning' }}">
            <div class="fw-semibold"><i class="bi bi-chat-left-text-fill me-1"></i> Catatan Admin LSP</div>
            <div class="small">{{ $form->review_notes }}</div>
        </div>
    @endif

    <div class="alert alert-light border small">
        <i class="bi bi-info-circle me-1"></i>
        APL-02 adalah <strong>asesmen mandiri Asesi</strong>. Status "Diterima Administratif" hanya menunjukkan
        kelengkapan formulir, bukan penetapan Kompeten/Belum Kompeten. Keputusan kompetensi dilakukan pada modul asesmen.
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card sim-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Informasi Formulir</span>
                    <x-apl02-status :status="$form->status" />
                </div>
                <div class="card-body">
                    <dl class="row mb-0 small">
                        <dt class="col-sm-4 text-muted">Nomor Formulir APL-02</dt>
                        <dd class="col-sm-8 font-monospace fw-semibold">{{ $form->displayNumber() }}</dd>

                        <dt class="col-sm-4 text-muted">Nomor Pendaftaran</dt>
                        <dd class="col-sm-8 font-monospace">{{ $form->registration?->registration_number ?? '-' }}</dd>

                        <dt class="col-sm-4 text-muted">Nama Asesi</dt>
                        <dd class="col-sm-8">{{ $form->applicant?->name ?? $form->registration?->applicant?->name ?? '-' }}</dd>

                        <dt class="col-sm-4 text-muted">NIK (disamarkan)</dt>
                        <dd class="col-sm-8 font-monospace">{{ $form->applicant?->maskedNik() ?? $form->registration?->applicant?->maskedNik() ?? '-' }}</dd>

                        <dt class="col-sm-4 text-muted">Skema Sertifikasi</dt>
                        <dd class="col-sm-8">
                            <div class="fw-semibold">{{ $form->registration?->scheme?->name ?? '-' }}</div>
                            <div class="text-muted font-monospace">{{ $form->registration?->scheme?->code }}</div>
                        </dd>

                        <dt class="col-sm-4 text-muted">Versi Skema / Formulir</dt>
                        <dd class="col-sm-8">{{ $form->schemeVersion?->version ?? $form->registration?->scheme?->version ?? '-' }} / {{ $form->form_version }}</dd>

                        <dt class="col-sm-4 text-muted">Mitra / TUK</dt>
                        <dd class="col-sm-8">{{ $form->registration?->mitra?->name ?? '-' }} / {{ $form->registration?->tuk?->name ?? '-' }}</dd>

                        <dt class="col-sm-4 text-muted">Tanggal Pengisian</dt>
                        <dd class="col-sm-8">{{ $form->started_at?->format('d-m-Y H:i') ?? $form->created_at?->format('d-m-Y H:i') ?? '-' }}</dd>

                        <dt class="col-sm-4 text-muted">Diajukan</dt>
                        <dd class="col-sm-8">{{ $form->submitted_at?->format('d-m-Y H:i') ?? '-' }}</dd>

                        <dt class="col-sm-4 text-muted">Diperiksa</dt>
                        <dd class="col-sm-8">
                            {{ $form->reviewed_at?->format('d-m-Y H:i') ?? '-' }}
                            @if ($form->reviewer) oleh {{ $form->reviewer->name }} @endif
                        </dd>
                    </dl>
                </div>
            </div>

            <div class="card sim-card mt-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Hasil Asesmen Mandiri</span>
                    <span class="badge text-bg-light fw-normal">{{ $progress['answered'] }}/{{ $progress['criteria'] }} KUK ({{ $progress['percentage'] }}%)</span>
                </div>
                <div class="card-body">
                    <div class="progress mb-3" style="height: .65rem;">
                        <div class="progress-bar bg-success" style="width: {{ $progress['percentage'] }}%"></div>
                    </div>

                    @foreach ($units as $unit)
                        <h2 class="h6 fw-bold border-bottom pb-2 mt-3">
                            <span class="font-monospace text-primary">{{ $unit->code }}</span> {{ $unit->title }}
                        </h2>
                        @foreach ($unit->elements as $element)
                            <div class="small fw-semibold mt-2 mb-1">
                                <span class="font-monospace text-primary">{{ $element->code }}</span> {{ $element->title }}
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm align-middle small mb-2">
                                    <thead>
                                        <tr>
                                            <th scope="col" style="width: 10%;">KUK</th>
                                            <th scope="col" style="width: 32%;">Kriteria</th>
                                            <th scope="col" style="width: 8%;">K/BK</th>
                                            <th scope="col">Bukti / Catatan</th>
                                            <th scope="col" style="width: 20%;">Dokumen</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($element->performanceCriteria as $criterion)
                                            @php($answer = $answers->get($criterion->id))
                                            <tr>
                                                <td class="font-monospace">{{ $criterion->code }}</td>
                                                <td>{{ $criterion->description }}</td>
                                                <td>
                                                    <span class="badge text-bg-{{ $answer?->self_assessment === 'K' ? 'success' : ($answer?->self_assessment === 'BK' ? 'warning' : 'secondary') }}">
                                                        {{ $answer?->self_assessment ?? '-' }}
                                                    </span>
                                                </td>
                                                <td>
                                                    @if ($answer?->evidence_description)<div>{{ $answer->evidence_description }}</div>@endif
                                                    @if ($answer?->experience_reference)<div class="text-muted">Pengalaman: {{ $answer->experience_reference }}</div>@endif
                                                    @if ($answer?->applicant_notes)<div class="text-muted">Catatan: {{ $answer->applicant_notes }}</div>@endif
                                                    @if (! $answer?->evidence_description && ! $answer?->experience_reference && ! $answer?->applicant_notes)
                                                        <span class="text-muted">-</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @forelse ($answer?->attachments ?? [] as $attachment)
                                                        <div class="mb-1">
                                                            <div class="font-monospace">{{ $attachment->original_name }}</div>
                                                            <div class="d-flex gap-1">
                                                                <a href="{{ route('apl02.evidence.preview', [$form, $attachment->id]) }}" class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" title="Pratinjau"><i class="bi bi-eye"></i></a>
                                                                <a href="{{ route('apl02.evidence.download', [$form, $attachment->id]) }}" class="btn btn-sm btn-outline-secondary" title="Unduh"><i class="bi bi-download"></i></a>
                                                            </div>
                                                        </div>
                                                    @empty
                                                        <span class="text-muted">-</span>
                                                    @endforelse
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endforeach
                    @endforeach
                </div>
            </div>

            <div class="card sim-card mt-3">
                <div class="card-header">Riwayat Status dan Audit</div>
                <div class="card-body">
                    <ol class="list-unstyled mb-0">
                        @forelse ($form->auditLogs()->limit(20)->get() as $log)
                            <li class="d-flex gap-3 pb-3 {{ $loop->last ? 'pb-0' : '' }}">
                                <div class="text-center" style="width: 1.5rem;">
                                    <span class="d-inline-block rounded-circle bg-primary" style="width: .6rem; height: .6rem; margin-top: .4rem;"></span>
                                </div>
                                <div class="small">
                                    <div class="fw-semibold">{{ ucfirst(str_replace(['apl02.', '_'], ['', ' '], $log->action)) }}</div>
                                    <div class="text-muted">{{ $log->created_at?->format('d-m-Y H:i') }} @if ($log->actor_name) &middot; {{ $log->actor_name }} @endif</div>
                                    @if ($log->summary)<div class="text-muted">{{ $log->summary }}</div>@endif
                                </div>
                            </li>
                        @empty
                            <li class="text-muted small">Belum ada riwayat.</li>
                        @endforelse
                    </ol>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card sim-card">
                <div class="card-header">Pemeriksaan Administratif</div>
                <div class="card-body">
                    @if ($allowedTransitions === [])
                        <div class="alert alert-light border small mb-0">
                            Formulir berstatus {{ $form->status->label() }}. Tidak ada transisi status yang tersedia.
                        </div>
                    @else
                        @if ($missing !== [])
                            <div class="alert alert-warning small">
                                Masih ada {{ count($missing) }} KUK belum lengkap. Formulir tetap dapat diminta revisi.
                            </div>
                        @endif
                        <form method="POST" action="{{ route('apl02.status', $form) }}">
                            @csrf
                            @method('PATCH')
                            <div class="mb-3">
                                <label for="status" class="form-label fw-semibold">Status Baru</label>
                                <select class="form-select @if ($errors->has('status')) is-invalid @endif" id="status" name="status" required>
                                    <option value="">Pilih status</option>
                                    @foreach ($allowedTransitions as $status)
                                        <option value="{{ $status->value }}" @selected(old('status') === $status->value)>{{ $status->label() }}</option>
                                    @endforeach
                                </select>
                                @if ($errors->has('status'))<div class="invalid-feedback">{{ $errors->first('status') }}</div>@endif
                            </div>
                            <div class="mb-3">
                                <label for="notes" class="form-label fw-semibold">Catatan <span class="text-muted small">(wajib untuk revisi/penolakan)</span></label>
                                <textarea class="form-control @if ($errors->has('notes')) is-invalid @endif" id="notes" name="notes" rows="4" maxlength="2000">{{ old('notes') }}</textarea>
                                @if ($errors->has('notes'))<div class="invalid-feedback">{{ $errors->first('notes') }}</div>@endif
                                <div class="form-text">Catatan dapat dibaca Asesi pada halaman APL-02.</div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-check2-circle me-1"></i> Simpan Keputusan Administratif
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="card sim-card mt-3">
                <div class="card-header">Ringkasan Kelengkapan</div>
                <div class="card-body small">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Unit / Elemen / KUK</span>
                        <span class="fw-semibold">{{ $progress['units'] }} / {{ $progress['elements'] }} / {{ $progress['criteria'] }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">KUK terisi</span>
                        <span class="fw-semibold">{{ $progress['answered'] }} ({{ $progress['percentage'] }}%)</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Pernyataan</span>
                        <span class="fw-semibold">{{ data_get($form->data, 'statement.accepted') ? 'Disetujui' : 'Belum' }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Versi pernyataan</span>
                        <span class="fw-semibold">{{ data_get($form->data, 'statement.version', '-') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
