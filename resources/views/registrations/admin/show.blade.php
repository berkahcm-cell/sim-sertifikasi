@extends('layouts.app')

@section('title', 'Detail Pendaftaran')

@section('page-header')
    <x-page-header :title="'Pendaftaran '.$registration->displayNumber()" subtitle="Verifikasi dan kelola status pendaftaran asesi.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Manajemen Pendaftaran', 'url' => route('registrations.index')],
                ['label' => $registration->displayNumber()],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('registrations.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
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

                        <dt class="col-sm-4 text-muted">Asesi</dt>
                        <dd class="col-sm-8">
                            <div class="fw-semibold">{{ $registration->applicant?->name ?? '-' }}</div>
                            <div class="text-muted">NIK: <span class="font-monospace">{{ $registration->applicant?->nikFor(auth()->user()) ?? '-' }}</span></div>
                            <div class="text-muted">{{ $registration->applicant?->email }} &middot; {{ $registration->applicant?->phone }}</div>
                        </dd>

                        <dt class="col-sm-4 text-muted">Skema</dt>
                        <dd class="col-sm-8">
                            <div class="fw-semibold">{{ $registration->scheme?->name ?? '-' }}</div>
                            <div class="text-muted font-monospace">{{ $registration->scheme?->code }}</div>
                            @if ($registration->schemeVersion)
                                <div class="text-muted">Versi: {{ $registration->schemeVersion->version }}</div>
                            @endif
                        </dd>

                        <dt class="col-sm-4 text-muted">Mitra</dt>
                        <dd class="col-sm-8">{{ $registration->mitra?->name ?? '-' }}</dd>

                        <dt class="col-sm-4 text-muted">TUK</dt>
                        <dd class="col-sm-8">{{ $registration->tuk?->name ?? '-' }}</dd>

                        <dt class="col-sm-4 text-muted">Sumber</dt>
                        <dd class="col-sm-8">{{ config('sim_serti.registration_sources.'.$registration->source, $registration->source) }}</dd>

                        <dt class="col-sm-4 text-muted">Tanggal Daftar</dt>
                        <dd class="col-sm-8">{{ $registration->registered_at?->format('d-m-Y H:i') ?? '-' }}</dd>

                        <dt class="col-sm-4 text-muted">Waktu Kirim</dt>
                        <dd class="col-sm-8">{{ $registration->submitted_at?->format('d-m-Y H:i') ?? '-' }}</dd>

                        <dt class="col-sm-4 text-muted">Diverifikasi</dt>
                        <dd class="col-sm-8">
                            {{ $registration->verified_at?->format('d-m-Y H:i') ?? '-' }}
                            @if ($registration->verifier) &middot; {{ $registration->verifier->name }} @endif
                        </dd>

                        <dt class="col-sm-4 text-muted">Catatan Asesi</dt>
                        <dd class="col-sm-8">{{ $registration->notes ?: '-' }}</dd>

                        @if ($registration->revision_notes)
                            <dt class="col-sm-4 text-muted">Catatan Revisi</dt>
                            <dd class="col-sm-8 text-warning">{{ $registration->revision_notes }}</dd>
                        @endif

                        @if ($registration->rejection_reason)
                            <dt class="col-sm-4 text-muted">Alasan Penolakan</dt>
                            <dd class="col-sm-8 text-danger">{{ $registration->rejection_reason }}</dd>
                        @endif
                    </dl>
                </div>
            </div>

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
                                    <div class="fw-semibold">{{ $history->from_status?->label() ?? 'Awal' }} &rarr; {{ $history->to_status->label() }}</div>
                                    <div class="text-muted">
                                        {{ $history->created_at?->format('d-m-Y H:i') }}
                                        @if ($history->changedBy) &middot; {{ $history->changedBy->name }} @endif
                                    </div>
                                    @if ($history->notes)<div class="text-muted">{{ $history->notes }}</div>@endif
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
                <div class="card-header">Kelola Status</div>
                <div class="card-body">
                    @can('verify', $registration)
                        @php
                            $transitions = collect($allowedTransitions)->reject(fn ($status) => $status === \App\Enums\RegistrationStatus::Submitted);
                        @endphp
                        @if ($transitions->isEmpty())
                            <div class="alert alert-light border small mb-0">
                                Status {{ $registration->status->label() }} bersifat final dan tidak memiliki transisi lanjutan.
                            </div>
                        @else
                            <form method="POST" action="{{ route('registrations.status', $registration) }}">
                                @csrf
                                @method('PATCH')
                                <div class="mb-3">
                                    <label for="status" class="form-label fw-semibold">Status Baru</label>
                                    <select class="form-select @error('status') is-invalid @enderror" id="status" name="status" required>
                                        <option value="">Pilih status</option>
                                        @foreach ($transitions as $status)
                                            <option value="{{ $status->value }}" @selected(old('status') === $status->value)>{{ $status->label() }}</option>
                                        @endforeach
                                    </select>
                                    @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="mb-3">
                                    <label for="notes" class="form-label fw-semibold">Catatan</label>
                                    <textarea class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" rows="3" maxlength="2000" placeholder="Wajib untuk revisi, penolakan, atau penarikan.">{{ old('notes') }}</textarea>
                                    @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-check2-circle me-1"></i> Simpan Perubahan Status
                                </button>
                            </form>
                        @endif
                    @else
                        <div class="alert alert-light border small mb-0">
                            Anda hanya dapat melihat pendaftaran ini. Perubahan status memerlukan kewenangan verifikasi.
                        </div>
                    @endcan
                </div>
            </div>

            <div class="card sim-card mt-3">
                <div class="card-header">Jejak Sistem</div>
                <div class="card-body small">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Dibuat oleh</span><span>{{ $registration->creator?->name ?? '-' }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Diperbarui oleh</span><span>{{ $registration->updater?->name ?? '-' }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Terakhir diubah</span><span>{{ $registration->updated_at?->format('d-m-Y H:i') }}</span></div>
                </div>
            </div>
        </div>
    </div>
@endsection
