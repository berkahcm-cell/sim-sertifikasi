@extends('layouts.app')

@section('title', 'Detail Pendaftaran')

@section('page-header')
    <x-page-header :title="'Pendaftaran '.$registration->displayNumber()" subtitle="Ringkasan data pendaftaran dan riwayat status.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Pendaftaran Saya', 'url' => route('registrations.my.index')],
                ['label' => $registration->displayNumber()],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('apl01.my.show', ['registration' => $registration]) }}" class="btn btn-outline-primary">
                <i class="bi bi-file-earmark-text me-1"></i> Formulir APL-01
            </a>
            @if ($registration->isEditableByApplicant())
                <a href="{{ route('registrations.my.edit', $registration) }}" class="btn btn-outline-secondary">
                    <i class="bi bi-pencil me-1"></i> Ubah Draf
                </a>
            @endif
            @if ($registration->registration_number)
                <a href="{{ route('registrations.my.proof', $registration) }}" class="btn btn-outline-primary">
                    <i class="bi bi-printer me-1"></i> Cetak Bukti
                </a>
            @endif
            @if (in_array(\App\Enums\RegistrationStatus::Withdrawn, $registration->status->allowedTransitions(), true))
                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#withdrawModal">
                    <i class="bi bi-x-circle me-1"></i> Tarik Pendaftaran
                </button>
            @endif
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @if ($registration->status === \App\Enums\RegistrationStatus::Revision && $registration->revision_notes)
        <div class="alert alert-warning">
            <div class="fw-semibold"><i class="bi bi-exclamation-triangle-fill me-1"></i> Pendaftaran memerlukan revisi</div>
            <div class="small">{{ $registration->revision_notes }}</div>
        </div>
    @endif

    @if ($registration->status === \App\Enums\RegistrationStatus::Rejected && $registration->rejection_reason)
        <div class="alert alert-danger">
            <div class="fw-semibold"><i class="bi bi-x-octagon-fill me-1"></i> Pendaftaran ditolak</div>
            <div class="small">{{ $registration->rejection_reason }}</div>
        </div>
    @endif

    @if ($registration->status === \App\Enums\RegistrationStatus::Withdrawn && $registration->withdrawal_reason)
        <div class="alert alert-secondary">
            <div class="fw-semibold"><i class="bi bi-info-circle-fill me-1"></i> Pendaftaran ditarik</div>
            <div class="small">{{ $registration->withdrawal_reason }}</div>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card sim-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Ringkasan Pendaftaran</span>
                    <x-registration-status :status="$registration->status" />
                </div>
                <div class="card-body">
                    <dl class="row mb-0 small">
                        <dt class="col-sm-4 text-muted">Nomor Pendaftaran</dt>
                        <dd class="col-sm-8 font-monospace">{{ $registration->displayNumber() }}</dd>

                        <dt class="col-sm-4 text-muted">Tanggal Daftar</dt>
                        <dd class="col-sm-8">{{ $registration->registered_at?->format('d-m-Y H:i') ?? '-' }}</dd>

                        <dt class="col-sm-4 text-muted">Waktu Dikirim</dt>
                        <dd class="col-sm-8">{{ $registration->submitted_at?->format('d-m-Y H:i') ?? '-' }}</dd>

                        <dt class="col-sm-4 text-muted">Skema</dt>
                        <dd class="col-sm-8">
                            <div class="fw-semibold">{{ $registration->scheme?->name ?? '-' }}</div>
                            <div class="text-muted font-monospace">{{ $registration->scheme?->code }}</div>
                            @if ($registration->schemeVersion)
                                <div class="text-muted">Versi skema: {{ $registration->schemeVersion->version }}</div>
                            @endif
                        </dd>

                        <dt class="col-sm-4 text-muted">Mitra</dt>
                        <dd class="col-sm-8">{{ $registration->mitra?->name ?? '-' }}</dd>

                        <dt class="col-sm-4 text-muted">TUK</dt>
                        <dd class="col-sm-8">{{ $registration->tuk?->name ?? '-' }}</dd>

                        <dt class="col-sm-4 text-muted">Sumber Pendaftaran</dt>
                        <dd class="col-sm-8">{{ config('sim_serti.registration_sources.'.$registration->source, $registration->source) }}</dd>

                        <dt class="col-sm-4 text-muted">Catatan</dt>
                        <dd class="col-sm-8">{{ $registration->notes ?: '-' }}</dd>
                    </dl>
                </div>
            </div>

            @if ($registration->scheme?->competencyUnits?->isNotEmpty())
                <div class="card sim-card mt-3">
                    <div class="card-header">Unit Kompetensi Skema</div>
                    <div class="card-body p-0">
                        <ul class="list-group list-group-flush">
                            @foreach ($registration->scheme->competencyUnits as $unit)
                                <li class="list-group-item d-flex justify-content-between align-items-start gap-3">
                                    <div>
                                        <div class="fw-semibold small">{{ $unit->title }}</div>
                                        <div class="text-muted small font-monospace">{{ $unit->code }}</div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <div class="card sim-card mt-3">
                <div class="card-header">Riwayat Status</div>
                <div class="card-body">
                    <ol class="list-unstyled mb-0">
                        @forelse ($registration->statusHistories as $history)
                            <li class="d-flex gap-3 pb-3 {{ $loop->last ? 'pb-0' : '' }}">
                                <div class="text-center" style="width: 1.5rem;">
                                    <span class="d-inline-block rounded-circle bg-primary" style="width: .6rem; height: .6rem; margin-top: .4rem;"></span>
                                </div>
                                <div class="small">
                                    <div class="fw-semibold">
                                        {{ $history->from_status?->label() ?? 'Awal' }} &rarr; {{ $history->to_status->label() }}
                                    </div>
                                    <div class="text-muted">
                                        {{ $history->created_at?->format('d-m-Y H:i') }}
                                        @if ($history->changedBy) &middot; {{ $history->changedBy->name }} @endif
                                    </div>
                                    @if ($history->notes)
                                        <div class="text-muted">{{ $history->notes }}</div>
                                    @endif
                                </div>
                            </li>
                        @empty
                            <li class="text-muted small">Belum ada riwayat status.</li>
                        @endforelse
                    </ol>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card sim-card">
                <div class="card-header">Tindakan</div>
                <div class="card-body">
                    @if ($registration->canBeSubmitted())
                        <form method="POST" action="{{ route('registrations.my.submit', $registration) }}" class="mb-3">
                            @csrf
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" value="1" id="agreement" name="agreement" required>
                                <label class="form-check-label small" for="agreement">
                                    Saya menyatakan seluruh data pendaftaran benar dan dapat dipertanggungjawabkan.
                                </label>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-send me-1"></i> Kirim Pendaftaran
                            </button>
                        </form>
                    @else
                        <div class="alert alert-light border small mb-3">
                            Pendaftaran telah dikirim. Perubahan hanya dapat dilakukan bila admin meminta revisi.
                        </div>
                    @endif

                    @if ($registration->verified_at)
                        <div class="small text-muted mb-2">
                            Diverifikasi {{ $registration->verified_at->format('d-m-Y H:i') }}
                            @if ($registration->verifier) oleh {{ $registration->verifier->name }} @endif
                        </div>
                    @endif

                    <a href="{{ route('registrations.my.index') }}" class="btn btn-outline-secondary w-100">
                        <i class="bi bi-arrow-left me-1"></i> Kembali ke Riwayat
                    </a>
                </div>
            </div>

            <div class="card sim-card mt-3">
                <div class="card-header">Langkah Selanjutnya</div>
                <div class="card-body small text-muted">
                    @switch($registration->status)
                        @case(\App\Enums\RegistrationStatus::Draft)
                            Periksa kembali data, lalu kirim pendaftaran untuk diverifikasi Admin LSP.
                            @break
                        @case(\App\Enums\RegistrationStatus::Submitted)
                            Pendaftaran menunggu pemeriksaan Admin LSP.
                            @break
                        @case(\App\Enums\RegistrationStatus::UnderReview)
                            Pendaftaran sedang ditinjau. Pantau halaman ini untuk pembaruan.
                            @break
                        @case(\App\Enums\RegistrationStatus::Revision)
                            Perbaiki data sesuai catatan, lalu kirim ulang pendaftaran.
                            @break
                        @case(\App\Enums\RegistrationStatus::Verified)
                            Pendaftaran terverifikasi. Tahap berikutnya akan diinformasikan oleh LSP.
                            @break
                        @case(\App\Enums\RegistrationStatus::Rejected)
                            Pendaftaran ditolak. Hubungi LSP bila memerlukan informasi lanjutan.
                            @break
                        @default
                            Pendaftaran telah ditarik dan tidak diproses lebih lanjut.
                    @endswitch
                </div>
            </div>
        </div>
    </div>

    @if (in_array(\App\Enums\RegistrationStatus::Withdrawn, $registration->status->allowedTransitions(), true))
        <div class="modal fade" id="withdrawModal" tabindex="-1" aria-labelledby="withdrawModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('registrations.my.withdraw', $registration) }}" class="modal-content">
                    @csrf
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="withdrawModalLabel">Tarik Pendaftaran</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted">Pendaftaran yang ditarik tidak akan diproses. Tindakan ini tercatat pada audit log.</p>
                        <label for="reason" class="form-label fw-semibold">Alasan Pembatalan <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="reason" name="reason" rows="3" required minlength="5" maxlength="2000"></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger">Ya, Tarik Pendaftaran</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection
