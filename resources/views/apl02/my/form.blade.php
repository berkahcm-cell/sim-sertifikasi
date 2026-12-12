@extends('layouts.app')

@section('title', 'Isi APL-02')

@section('page-header')
    <x-page-header title="Isi Formulir APL-02" subtitle="Lakukan penilaian mandiri setiap KUK, simpan draf bertahap, lalu ajukan bila lengkap.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'APL-02', 'url' => route('apl02.my.index')],
                ['label' => 'Pendaftaran', 'url' => route('apl02.my.show', ['registration' => $registration])],
                ['label' => 'Isi Formulir'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('apl02.my.show', ['registration' => $registration]) }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
            <a href="{{ route('apl02.my.preview', ['registration' => $registration]) }}" class="btn btn-outline-primary">
                <i class="bi bi-eye me-1"></i> Pratinjau
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @php
        $error = fn (string $key) => $errors->first($key);
        $valueFor = function (int $criterionId, string $field, mixed $default = null) use ($answers) {
            $answer = $answers->get($criterionId);

            return old("answers.{$criterionId}.{$field}", $answer?->{$field} ?? $default);
        };
    @endphp

    <div class="alert alert-light border small">
        <i class="bi bi-info-circle me-1"></i>
        Pilihan <strong>K (Kompeten)</strong> / <strong>BK (Belum Kompeten)</strong> di sini adalah penilaian mandiri Anda.
        Ini <strong>bukan keputusan kompetensi final</strong>. Asesor akan melakukan verifikasi melalui proses asesmen.
    </div>

    @if ($form->status === \App\Enums\Apl02Status::Revision && $form->review_notes)
        <div class="alert alert-warning">
            <div class="fw-semibold"><i class="bi bi-arrow-repeat me-1"></i> Catatan revisi Admin LSP</div>
            <div class="small">{{ $form->review_notes }}</div>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <div class="fw-semibold"><i class="bi bi-x-octagon-fill me-1"></i> Periksa kembali isian berikut</div>
            <ul class="mb-0 small">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card sim-card mb-3">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small mb-2">
                <div>
                    <span class="text-muted">Nomor Formulir:</span>
                    <span class="font-monospace fw-semibold">{{ $form->displayNumber() }}</span>
                    <span class="text-muted ms-3">Skema:</span>
                    <span class="fw-semibold">{{ $registration->scheme?->name }}</span>
                </div>
                <div class="fw-semibold">{{ $progress['answered'] }}/{{ $progress['criteria'] }} KUK terisi ({{ $progress['percentage'] }}%)</div>
            </div>
            <div class="progress" style="height: .75rem;">
                <div class="progress-bar bg-success" style="width: {{ $progress['percentage'] }}%"></div>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('apl02.my.update', ['registration' => $registration]) }}" id="apl02-answers-form">
        @csrf
        @method('PUT')

        <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="small text-muted">Jawaban disimpan per formulir. Anda dapat menyimpan sebagian lalu melanjutkan nanti.</div>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save me-1"></i> Simpan Draf
            </button>
        </div>

        <div class="accordion" id="apl02-units">
            @foreach ($units as $unitIndex => $unit)
                @php
                    $unitRow = collect($progress['unit_rows'])->first(fn ($row) => (int) $row['unit']->id === (int) $unit->id);
                    $unitPercentage = $unitRow['percentage'] ?? 0;
                @endphp
                <div class="accordion-item mb-3 border rounded-3 overflow-hidden">
                    <h2 class="accordion-header" id="unit-heading-{{ $unit->id }}">
                        <button class="accordion-button {{ $loop->first ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#unit-body-{{ $unit->id }}" aria-expanded="{{ $loop->first ? 'true' : 'false' }}" aria-controls="unit-body-{{ $unit->id }}">
                            <span class="d-flex flex-wrap align-items-center gap-2 w-100 me-3">
                                <span class="badge text-bg-primary font-monospace">{{ $unit->code }}</span>
                                <span class="fw-semibold">{{ $unit->title }}</span>
                                <span class="ms-auto small text-muted">
                                    {{ $unit->elements->count() }} elemen &middot;
                                    {{ $unitRow['criteria'] ?? 0 }} KUK &middot;
                                    {{ $unitRow['answered'] ?? 0 }} terisi
                                </span>
                                <span class="badge text-bg-{{ $unitPercentage === 100 ? 'success' : ($unitPercentage > 0 ? 'warning' : 'secondary') }}">{{ $unitPercentage }}%</span>
                            </span>
                        </button>
                    </h2>
                    <div id="unit-body-{{ $unit->id }}" class="accordion-collapse collapse {{ $loop->first ? 'show' : '' }}" aria-labelledby="unit-heading-{{ $unit->id }}" data-bs-parent="#apl02-units">
                        <div class="accordion-body">
                            @if ($unit->description)
                                <p class="small text-muted">{{ $unit->description }}</p>
                            @endif

                            @foreach ($unit->elements as $element)
                                <div class="border-top pt-3 mt-3">
                                    <div class="fw-semibold small mb-2">
                                        <span class="font-monospace text-primary">{{ $element->code }}</span>
                                        {{ $element->title }}
                                    </div>
                                    @if ($element->description)
                                        <div class="text-muted small mb-2">{{ $element->description }}</div>
                                    @endif

                                    @foreach ($element->performanceCriteria as $criterion)
                                        @php($answerId = $criterion->id)
                                        <div class="border rounded-3 p-3 mb-3 bg-light-subtle">
                                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                                <div class="small">
                                                    <span class="badge text-bg-light text-dark font-monospace">{{ $criterion->code }}</span>
                                                    <span>{{ $criterion->description }}</span>
                                                </div>
                                                @if ($valueFor($answerId, 'self_assessment'))
                                                    <span class="badge text-bg-{{ $valueFor($answerId, 'self_assessment') === 'K' ? 'success' : 'warning' }} flex-shrink-0">
                                                        {{ $options[$valueFor($answerId, 'self_assessment')] ?? '' }}
                                                    </span>
                                                @endif
                                            </div>

                                            <input type="hidden" name="answers[{{ $answerId }}][performance_criteria_id]" value="{{ $answerId }}">

                                            <div class="row g-2">
                                                <div class="col-md-4">
                                                    <label class="form-label small fw-semibold" for="self-assessment-{{ $answerId }}">Penilaian Mandiri</label>
                                                    <select class="form-select form-select-sm @if ($error("answers.{$answerId}.self_assessment")) is-invalid @endif" id="self-assessment-{{ $answerId }}" name="answers[{{ $answerId }}][self_assessment]">
                                                        <option value="">Pilih K/BK</option>
                                                        @foreach ($options as $optionValue => $optionLabel)
                                                            <option value="{{ $optionValue }}" @selected($valueFor($answerId, 'self_assessment') === $optionValue)>{{ $optionValue }} - {{ $optionLabel }}</option>
                                                        @endforeach
                                                    </select>
                                                    @if ($error("answers.{$answerId}.self_assessment"))<div class="invalid-feedback">{{ $error("answers.{$answerId}.self_assessment") }}</div>@endif
                                                </div>
                                                <div class="col-md-8">
                                                    <label class="form-label small fw-semibold" for="evidence-description-{{ $answerId }}">Deskripsi/Keterangan Bukti</label>
                                                    <textarea class="form-control form-control-sm @if ($error("answers.{$answerId}.evidence_description")) is-invalid @endif" id="evidence-description-{{ $answerId }}" name="answers[{{ $answerId }}][evidence_description]" rows="2" maxlength="4000" placeholder="Contoh: SOP kerja, laporan proyek, atau pengalaman yang relevan">{{ $valueFor($answerId, 'evidence_description') }}</textarea>
                                                    @if ($error("answers.{$answerId}.evidence_description"))<div class="invalid-feedback">{{ $error("answers.{$answerId}.evidence_description") }}</div>@endif
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold" for="experience-reference-{{ $answerId }}">Referensi Pengalaman Kerja</label>
                                                    <input type="text" class="form-control form-control-sm" id="experience-reference-{{ $answerId }}" name="answers[{{ $answerId }}][experience_reference]" value="{{ $valueFor($answerId, 'experience_reference') }}" maxlength="2000" placeholder="Perusahaan, jabatan, dan periode">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold" for="applicant-notes-{{ $answerId }}">Catatan Asesi</label>
                                                    <input type="text" class="form-control form-control-sm" id="applicant-notes-{{ $answerId }}" name="answers[{{ $answerId }}][applicant_notes]" value="{{ $valueFor($answerId, 'applicant_notes') }}" maxlength="2000">
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="d-flex flex-wrap justify-content-between gap-2 mb-4">
            <a href="{{ route('apl02.my.show', ['registration' => $registration]) }}" class="btn btn-outline-secondary">
                <i class="bi bi-x-circle me-1"></i> Kembali
            </a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save me-1"></i> Simpan Draf Jawaban
            </button>
        </div>
    </form>

    <div class="card sim-card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Bukti Pendukung</span>
            <span class="badge text-bg-light fw-normal">Format: {{ strtoupper($evidenceMimes) }} &middot; Maks. {{ number_format($evidenceMaxKb / 1024, 1) }} MB</span>
        </div>
        <div class="card-body">
            <p class="small text-muted">
                Bukti tidak wajib untuk setiap KUK kecuali ditetapkan kebijakan LSP. Simpan jawaban terlebih dahulu
                agar KUK memiliki tempat unggah bukti. Berkas disimpan pada penyimpanan privat dan hanya dapat diakses pengguna berwenang.
            </p>

            @forelse ($answers as $answer)
                @php($criterion = $answer->performanceCriterion)
                <div class="border rounded-3 p-3 mb-3">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div class="small">
                            <div class="fw-semibold">
                                <span class="font-monospace text-primary">{{ $criterion?->code }}</span>
                                {{ $criterion?->description }}
                            </div>
                            <div class="text-muted">{{ $answer->unit?->code }} &middot; {{ $answer->element?->code }}</div>
                        </div>
                        <span class="badge text-bg-{{ $answer->self_assessment === 'K' ? 'success' : 'warning' }}">
                            {{ $options[$answer->self_assessment] ?? 'Belum diisi' }}
                        </span>
                    </div>

                    @foreach ($answer->attachments as $attachment)
                        <div class="d-flex flex-wrap align-items-center gap-2 mt-2 small">
                            <i class="bi bi-paperclip"></i>
                            <span class="font-monospace">{{ $attachment->original_name }}</span>
                            <span class="text-muted">{{ number_format($attachment->size / 1024, 1) }} KB</span>
                            <a href="{{ route('apl02.my.evidence.preview', ['registration' => $registration, 'attachment' => $attachment->id]) }}" class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener">
                                <i class="bi bi-eye"></i>
                            </a>
                            <a href="{{ route('apl02.my.evidence.download', ['registration' => $registration, 'attachment' => $attachment->id]) }}" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-download"></i>
                            </a>
                            <form method="POST" action="{{ route('apl02.my.evidence.destroy', ['registration' => $registration, 'answer' => $answer->id, 'attachment' => $attachment->id]) }}" onsubmit="return confirm('Hapus bukti ini dari draf?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    @endforeach

                    <form method="POST" action="{{ route('apl02.my.evidence.store', ['registration' => $registration, 'answer' => $answer->id]) }}" enctype="multipart/form-data" class="row g-2 align-items-end mt-2">
                        @csrf
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold" for="evidence-{{ $answer->id }}">Jenis Bukti</label>
                            <select class="form-select form-select-sm" id="evidence-category-{{ $answer->id }}" name="category">
                                @foreach ($evidenceCategories as $categoryKey => $categoryLabel)
                                    <option value="{{ $categoryKey }}">{{ $categoryLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold" for="evidence-{{ $answer->id }}">Dokumen</label>
                            <input type="file" class="form-control form-control-sm @if ($error('evidence')) is-invalid @endif" id="evidence-{{ $answer->id }}" name="evidence" required>
                            @if ($error('evidence'))<div class="invalid-feedback">{{ $error('evidence') }}</div>@endif
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-sm btn-outline-primary w-100">
                                <i class="bi bi-upload me-1"></i> Unggah
                            </button>
                        </div>
                    </form>
                </div>
            @empty
                <div class="text-muted small">Belum ada jawaban tersimpan. Simpan draf jawaban terlebih dahulu untuk mengunggah bukti.</div>
            @endforelse
        </div>
    </div>

    <div class="card sim-card mb-4">
        <div class="card-header">Pernyataan dan Pengajuan</div>
        <div class="card-body">
            <p class="small text-muted">{{ $statement }}</p>
            <p class="small text-muted mb-3">
                Versi pernyataan <span class="font-monospace">{{ config('sim_serti.apl02_statement_version') }}</span>.
                APL-02 bukan keputusan kompetensi final.
            </p>

            @if ($missing !== [])
                <div class="alert alert-warning small mb-3">
                    Lengkapi {{ count($missing) }} KUK berikut sebelum mengajukan: {{ implode(', ', array_slice($missing, 0, 8)) }}{{ count($missing) > 8 ? ' dan lainnya' : '' }}.
                </div>
            @endif

            <form method="POST" action="{{ route('apl02.my.submit', ['registration' => $registration]) }}">
                @csrf
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" value="1" id="agreement" name="agreement" required>
                    <label class="form-check-label small" for="agreement">
                        Saya menyatakan penilaian mandiri ini benar dan menyetujui pernyataan di atas.
                    </label>
                </div>
                <button type="submit" class="btn btn-success" @disabled($missing !== [])>
                    <i class="bi bi-send me-1"></i> Ajukan Formulir APL-02
                </button>
            </form>
        </div>
    </div>
@endsection
