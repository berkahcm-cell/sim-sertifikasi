@extends('layouts.app')

@section('title', 'Formulir APL-01')

@section('page-header')
    <x-page-header title="Formulir APL-01" subtitle="Permohonan Sertifikasi Kompetensi untuk pendaftaran {{ $registration->displayNumber() }}.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Pendaftaran Saya', 'url' => route('registrations.my.index')],
                ['label' => 'APL-01'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('registrations.my.show', $registration) }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Detail Pendaftaran
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @php
        $isEditable = $form?->isEditableByApplicant() ?? false;
        $canPrint = $form && in_array($form->status, [\App\Enums\FormStatus::Submitted, \App\Enums\FormStatus::UnderReview, \App\Enums\FormStatus::Verified], true);
    @endphp

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card sim-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Informasi Pendaftaran</span>
                    @if ($form)
                        <x-apl01-status :status="$form->status" />
                    @endif
                </div>
                <div class="card-body">
                    <dl class="row mb-0 small">
                        <dt class="col-sm-4 text-muted">Nomor Pendaftaran</dt>
                        <dd class="col-sm-8 font-monospace">{{ $registration->displayNumber() }}</dd>

                        <dt class="col-sm-4 text-muted">Tanggal Pendaftaran</dt>
                        <dd class="col-sm-8">{{ $registration->registered_at?->format('d-m-Y H:i') ?? '-' }}</dd>

                        <dt class="col-sm-4 text-muted">Skema Sertifikasi</dt>
                        <dd class="col-sm-8">
                            <div class="fw-semibold">{{ $registration->scheme?->name ?? '-' }}</div>
                            <div class="text-muted font-monospace">{{ $registration->scheme?->code }}</div>
                        </dd>

                        <dt class="col-sm-4 text-muted">Mitra</dt>
                        <dd class="col-sm-8">{{ $registration->mitra?->name ?? '-' }}</dd>

                        <dt class="col-sm-4 text-muted">TUK</dt>
                        <dd class="col-sm-8">{{ $registration->tuk?->name ?? '-' }}</dd>

                        <dt class="col-sm-4 text-muted">Status Pendaftaran</dt>
                        <dd class="col-sm-8"><x-registration-status :status="$registration->status" /></dd>

                        @if ($form)
                            <dt class="col-sm-4 text-muted">Nomor Formulir</dt>
                            <dd class="col-sm-8 font-monospace">{{ $form->displayNumber() }}</dd>

                            <dt class="col-sm-4 text-muted">Versi Formulir</dt>
                            <dd class="col-sm-8">{{ $form->form_version }}</dd>

                            <dt class="col-sm-4 text-muted">Diajukan</dt>
                            <dd class="col-sm-8">{{ $form->submitted_at?->format('d-m-Y H:i') ?? '-' }}</dd>
                        @endif
                    </dl>
                </div>
            </div>

            @if (! $form)
                <div class="card sim-card mt-3">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-file-earmark-plus fs-1 text-primary d-block mb-3"></i>
                        <h2 class="h5">Formulir APL-01 belum dibuat</h2>
                        <p class="text-muted small mb-4">
                            Formulir akan terhubung dengan pendaftaran ini. Data pribadi diambil otomatis dari profil
                            Asesi dan dapat dilengkapi sebelum diajukan.
                        </p>
                        <form method="POST" action="{{ route('apl01.my.store', ['registration' => $registration]) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-plus-circle me-1"></i> Buat Formulir APL-01
                            </button>
                        </form>
                    </div>
                </div>
            @else
                @if ($missingFields !== [])
                    <div class="alert alert-warning mt-3">
                        <div class="fw-semibold"><i class="bi bi-exclamation-triangle-fill me-1"></i> Formulir belum lengkap</div>
                        <div class="small">{{ implode(', ', $missingFields) }}.</div>
                    </div>
                @endif

                @if ($form->status === \App\Enums\FormStatus::Revision && $form->review_notes)
                    <div class="alert alert-warning">
                        <div class="fw-semibold"><i class="bi bi-arrow-repeat me-1"></i> Permintaan revisi Admin LSP</div>
                        <div class="small">{{ $form->review_notes }}</div>
                    </div>
                @endif

                @if ($form->status === \App\Enums\FormStatus::Rejected && $form->review_notes)
                    <div class="alert alert-danger">
                        <div class="fw-semibold"><i class="bi bi-x-octagon-fill me-1"></i> Formulir ditolak</div>
                        <div class="small">{{ $form->review_notes }}</div>
                    </div>
                @endif

                <div class="card sim-card mt-3">
                    <div class="card-header">Kelengkapan Persyaratan Administrasi</div>
                    <div class="card-body">
                        @forelse ($requirements as $requirement)
                            @php($document = $documents->get($requirement->id))
                            <div class="d-flex justify-content-between align-items-start gap-3 border-bottom py-2">
                                <div class="small">
                                    <div class="fw-semibold">
                                        {{ $requirement->name }}
                                        @if ($requirement->is_required)
                                            <span class="badge text-bg-danger ms-1">Wajib</span>
                                        @else
                                            <span class="badge text-bg-light text-dark ms-1">Opsional</span>
                                        @endif
                                    </div>
                                    @if ($requirement->description)
                                        <div class="text-muted">{{ $requirement->description }}</div>
                                    @endif
                                    <div class="text-muted">Format: {{ strtoupper($requirement->mimesList()) }} &middot; Maks. {{ number_format($requirement->maxFileSizeKb() / 1024, 1) }} MB</div>
                                </div>
                                <div class="text-end small">
                                    @if ($document)
                                        <span class="badge text-bg-{{ $document->status->badgeClass() }}">{{ $document->status->label() }}</span>
                                        <div class="text-muted mt-1">{{ $document->original_name }}</div>
                                        @if ($document->latestVerification?->notes)
                                            <div class="text-{{ $document->status === \App\Enums\DocumentStatus::Valid ? 'muted' : 'danger' }} mt-1">
                                                <i class="bi bi-chat-left-text me-1"></i>{{ $document->latestVerification->notes }}
                                            </div>
                                        @endif
                                    @else
                                        <span class="badge text-bg-secondary">Belum diunggah</span>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="text-muted small">Belum ada persyaratan administrasi yang dikonfigurasi untuk skema ini.</div>
                        @endforelse
                    </div>
                </div>

                <div class="card sim-card mt-3">
                    <div class="card-header">Riwayat Pemeriksaan</div>
                    <div class="card-body">
                        <ol class="list-unstyled mb-0">
                            @forelse ($form->verifications as $verification)
                                <li class="d-flex gap-3 pb-3 {{ $loop->last ? 'pb-0' : '' }}">
                                    <div class="text-center" style="width: 1.5rem;">
                                        <span class="d-inline-block rounded-circle bg-primary" style="width: .6rem; height: .6rem; margin-top: .4rem;"></span>
                                    </div>
                                    <div class="small">
                                        <div class="fw-semibold">{{ $verification->verification_status->label() }}</div>
                                        <div class="text-muted">
                                            {{ $verification->reviewed_at?->format('d-m-Y H:i') }}
                                            @if ($verification->reviewer) &middot; {{ $verification->reviewer->name }} @endif
                                        </div>
                                        @if ($verification->notes)
                                            <div class="text-muted">{{ $verification->notes }}</div>
                                        @endif
                                    </div>
                                </li>
                            @empty
                                <li class="text-muted small">Belum ada riwayat pemeriksaan.</li>
                            @endforelse
                        </ol>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-4">
            <div class="card sim-card">
                <div class="card-header">Tindakan</div>
                <div class="card-body d-grid gap-2">
                    @if ($form && $isEditable)
                        <a href="{{ route('apl01.my.edit', ['registration' => $registration]) }}" class="btn btn-primary">
                            <i class="bi bi-pencil-square me-1"></i> {{ $form->status === \App\Enums\FormStatus::Revision ? 'Perbaiki Formulir' : 'Lanjutkan Pengisian' }}
                        </a>
                    @endif

                    @if ($form)
                        <a href="{{ route('apl01.my.preview', ['registration' => $registration]) }}" class="btn btn-outline-secondary">
                            <i class="bi bi-eye me-1"></i> Pratinjau Formulir
                        </a>
                        @if ($canPrint)
                            <a href="{{ route('apl01.my.pdf', ['registration' => $registration]) }}" class="btn btn-outline-secondary" target="_blank" rel="noopener">
                                <i class="bi bi-file-earmark-pdf me-1"></i> Cetak PDF
                            </a>
                        @endif
                    @endif

                    <a href="{{ route('registrations.my.index') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1"></i> Kembali
                    </a>
                </div>
            </div>

            <div class="card sim-card mt-3">
                <div class="card-header">Alur APL-01</div>
                <div class="card-body small text-muted">
                    <ol class="ps-3 mb-0">
                        <li>Isi data pribadi, pekerjaan, dan tujuan permohonan.</li>
                        <li>Unggah dokumen persyaratan yang diminta skema.</li>
                        <li>Simpan draf kapan saja, lalu ajukan bila lengkap.</li>
                        <li>Admin LSP memeriksa dan dapat meminta revisi.</li>
                        <li>Setelah terverifikasi, formulir dapat dicetak menjadi PDF.</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
@endsection
