@extends('layouts.app')

@section('title', 'Pratinjau APL-02')

@section('page-header')
    <x-page-header title="Pratinjau Formulir APL-02" subtitle="Periksa seluruh penilaian mandiri sebelum mengajukan formulir.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'APL-02', 'url' => route('apl02.my.index')],
                ['label' => 'Pendaftaran', 'url' => route('apl02.my.show', ['registration' => $registration])],
                ['label' => 'Pratinjau'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @if ($form->isEditableByApplicant())
                <a href="{{ route('apl02.my.edit', ['registration' => $registration]) }}" class="btn btn-outline-secondary">
                    <i class="bi bi-pencil me-1"></i> Ubah
                </a>
            @endif
            @if ($form->isSubmitted() || $form->status->isFinal())
                <a href="{{ route('apl02.my.pdf', ['registration' => $registration]) }}" class="btn btn-outline-primary" target="_blank" rel="noopener">
                    <i class="bi bi-file-earmark-pdf me-1"></i> Cetak PDF
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @if ($missing !== [])
        <div class="alert alert-warning">
            <div class="fw-semibold"><i class="bi bi-exclamation-triangle-fill me-1"></i> Penilaian mandiri belum lengkap</div>
            <div class="small">Masih ada {{ count($missing) }} KUK yang belum memiliki jawaban K/BK.</div>
        </div>
    @endif

    <div class="card sim-card">
        <div class="card-body p-4 p-md-5">
            <div class="text-center border-bottom pb-4 mb-4">
                <div class="fw-bold fs-5">{{ config('sim_serti.organization') }}</div>
                <div class="text-muted small">Sistem Informasi Manajemen Sertifikasi Kompetensi</div>
                <div class="h6 fw-semibold mt-3 mb-0">FORMULIR ASESMEN MANDIRI (APL-02)</div>
                <div class="mt-2"><x-apl02-status :status="$form->status" /></div>
            </div>

            <div class="row g-3 small mb-4">
                <div class="col-md-6"><span class="text-muted d-block">Nomor Formulir APL-02</span><span class="font-monospace fw-semibold">{{ $form->displayNumber() }}</span></div>
                <div class="col-md-6"><span class="text-muted d-block">Nomor Pendaftaran</span><span class="font-monospace fw-semibold">{{ $registration->displayNumber() }}</span></div>
                <div class="col-md-6"><span class="text-muted d-block">Nama Asesi</span><span class="fw-semibold">{{ $registration->applicant?->name ?? '-' }}</span></div>
                <div class="col-md-6"><span class="text-muted d-block">NIK (disamarkan)</span><span class="font-monospace">{{ $registration->applicant?->maskedNik() ?? '-' }}</span></div>
                <div class="col-md-6"><span class="text-muted d-block">Skema Sertifikasi</span><span class="fw-semibold">{{ $registration->scheme?->name }} ({{ $registration->scheme?->code }})</span></div>
                <div class="col-md-6"><span class="text-muted d-block">Versi Skema / Formulir</span><span class="fw-semibold">{{ $registration->schemeVersion?->version ?? $registration->scheme?->version ?? '-' }} / {{ $form->form_version }}</span></div>
                <div class="col-md-6"><span class="text-muted d-block">Mitra</span><span class="fw-semibold">{{ $registration->mitra?->name ?? '-' }}</span></div>
                <div class="col-md-6"><span class="text-muted d-block">TUK</span><span class="fw-semibold">{{ $registration->tuk?->name ?? '-' }}</span></div>
            </div>

            <div class="alert alert-light border small">
                <i class="bi bi-info-circle me-1"></i>
                Formulir ini merupakan <strong>asesmen mandiri Asesi</strong>. Pilihan K/BK bukan keputusan kompetensi final.
                Penetapan kompeten/belum kompeten dilakukan melalui asesmen oleh Asesor yang berwenang.
            </div>

            @foreach ($units as $unit)
                <h2 class="h6 fw-bold border-bottom pb-2 mt-4">
                    <span class="font-monospace text-primary">{{ $unit->code }}</span> {{ $unit->title }}
                </h2>
                @if ($unit->description)
                    <p class="small text-muted">{{ $unit->description }}</p>
                @endif

                @foreach ($unit->elements as $element)
                    <div class="small fw-semibold mt-3 mb-2">
                        <span class="font-monospace text-primary">{{ $element->code }}</span> {{ $element->title }}
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle small mb-3">
                            <thead>
                                <tr>
                                    <th scope="col" style="width: 8%;">KUK</th>
                                    <th scope="col" style="width: 32%;">Kriteria Unjuk Kerja</th>
                                    <th scope="col" style="width: 10%;">K/BK</th>
                                    <th scope="col">Keterangan Bukti / Pengalaman</th>
                                    <th scope="col" style="width: 18%;">Dokumen</th>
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
                                            @if ($answer?->evidence_description)
                                                <div>{{ $answer->evidence_description }}</div>
                                            @endif
                                            @if ($answer?->experience_reference)
                                                <div class="text-muted">Pengalaman: {{ $answer->experience_reference }}</div>
                                            @endif
                                            @if ($answer?->applicant_notes)
                                                <div class="text-muted">Catatan: {{ $answer->applicant_notes }}</div>
                                            @endif
                                            @if (! $answer?->evidence_description && ! $answer?->experience_reference && ! $answer?->applicant_notes)
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            @forelse ($answer?->attachments ?? [] as $attachment)
                                                <div class="font-monospace">{{ $attachment->original_name }}</div>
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

            <h2 class="h6 fw-bold border-bottom pb-2 mt-4">Pernyataan Asesi</h2>
            <p class="small">{{ $statement }}</p>
            <div class="small text-muted">
                @if (data_get($form->data, 'statement.accepted'))
                    Disetujui pada {{ $form->submitted_at?->format('d-m-Y H:i') ?? '-' }} oleh {{ $registration->applicant?->name ?? '-' }}.
                    Versi pernyataan: {{ data_get($form->data, 'statement.version', config('sim_serti.apl02_statement_version')) }}.
                @else
                    Pernyataan belum disetujui. Pernyataan akan dicatat saat formulir diajukan.
                @endif
            </div>
        </div>
    </div>

    @if ($form->isEditableByApplicant())
        <div class="card sim-card mt-3">
            <div class="card-header">Ajukan Formulir</div>
            <div class="card-body">
                @if ($missing !== [])
                    <div class="alert alert-warning small mb-3">Lengkapi seluruh KUK sebelum mengajukan formulir.</div>
                @endif
                <form method="POST" action="{{ route('apl02.my.submit', ['registration' => $registration]) }}">
                    @csrf
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" value="1" id="agreement" name="agreement" required>
                        <label class="form-check-label small" for="agreement">
                            Saya menyatakan penilaian mandiri pada pratinjau ini benar dan menyetujui pernyataan di atas.
                        </label>
                    </div>
                    <button type="submit" class="btn btn-success" @disabled($missing !== [])>
                        <i class="bi bi-send me-1"></i> Ajukan Formulir APL-02
                    </button>
                </form>
            </div>
        </div>
    @endif
@endsection
