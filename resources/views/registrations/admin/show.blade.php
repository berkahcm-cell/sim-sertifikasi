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
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Verifikasi Administrasi</span>
                    @if ($administrativeChecklist['ready'])
                        <span class="badge text-bg-success">Lengkap</span>
                    @else
                        <span class="badge text-bg-warning">{{ count($administrativeChecklist['blockers']) }} item belum lengkap</span>
                    @endif
                </div>
                <div class="card-body">
                    <p class="small text-muted mb-3">
                        Checklist ini adalah gerbang administrasi sebelum penjadwalan asesmen. Verifikasi administrasi
                        tidak menetapkan keputusan kompetensi.
                    </p>

                    <ul class="list-group list-group-flush">
                        @foreach ($administrativeChecklist['items'] as $item)
                            @php
                                $badge = match ($item['status']) {
                                    'pass' => 'success',
                                    'pending' => 'warning',
                                    default => 'danger',
                                };
                                $icon = match ($item['status']) {
                                    'pass' => 'check2-circle',
                                    'pending' => 'hourglass-split',
                                    default => 'x-octagon',
                                };
                            @endphp
                            <li class="list-group-item px-0 d-flex gap-3">
                                <i class="bi bi-{{ $icon }} text-{{ $badge }} fs-5"></i>
                                <div class="small flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <span class="fw-semibold">{{ $item['label'] }}</span>
                                        <span class="badge text-bg-{{ $badge }}">{{ $item['status'] === 'pass' ? 'Lengkap' : ($item['status'] === 'pending' ? 'Menunggu' : 'Belum') }}</span>
                                    </div>
                                    <div class="text-muted">{{ $item['message'] }}</div>
                                    @if ($item['link'])
                                        <a href="{{ $item['link'] }}" class="small">Buka detail</a>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    @if ($administrativeChecklist['ready'])
                        <div class="alert alert-success small mt-3 mb-0">
                            <i class="bi bi-check2-circle me-1"></i> Seluruh komponen administrasi sudah lengkap dan dapat disetujui.
                        </div>
                    @else
                        <div class="alert alert-warning small mt-3 mb-0">
                            <div class="fw-semibold"><i class="bi bi-exclamation-triangle-fill me-1"></i> Belum dapat disetujui</div>
                            <div>Selesaikan: {{ implode(', ', $administrativeChecklist['blockers']) }}.</div>
                        </div>
                    @endif
                </div>
            </div>

            @if (! empty($certificationProgress))
                <div class="mt-3">
                    @include('whatsapp._progress_card', [
                        'progress' => $certificationProgress,
                        'registration' => $registration,
                        'progressShowUrl' => route('whatsapp.progress.show', $registration),
                    ])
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
                            $transitions = collect($allowedTransitions)->reject(fn ($status) => in_array($status, [
                                \App\Enums\RegistrationStatus::Submitted,
                                \App\Enums\RegistrationStatus::Verified,
                            ], true));
                        @endphp
                        @if ($transitions->isEmpty())
                            <div class="alert alert-light border small mb-0">
                                Status {{ $registration->status->label() }} bersifat final dan tidak memiliki transisi lanjutan.
                            </div>
                        @else
                            <p class="small text-muted">
                                Persetujuan kelengkapan administrasi dilakukan melalui panel <strong>Keputusan Administrasi</strong>.
                            </p>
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
                <div class="card-header">Keputusan Administrasi</div>
                <div class="card-body">
                    @can('verify', $registration)
                        @if (in_array($registration->status, [\App\Enums\RegistrationStatus::Submitted, \App\Enums\RegistrationStatus::UnderReview], true))
                            <form method="POST" action="{{ route('registrations.administration', $registration) }}">
                                @csrf
                                @method('PATCH')
                                <div class="mb-3">
                                    <label for="decision" class="form-label fw-semibold">Keputusan</label>
                                    <select class="form-select @error('decision') is-invalid @enderror" id="decision" name="decision" required>
                                        <option value="">Pilih keputusan</option>
                                        <option value="approve" @disabled(! $administrativeChecklist['ready']) @selected(old('decision') === 'approve')>
                                            Setujui Kelengkapan Administrasi
                                        </option>
                                        <option value="revision" @selected(old('decision') === 'revision')>Kembalikan untuk Perbaikan</option>
                                        <option value="reject" @selected(old('decision') === 'reject')>Tolak Pendaftaran</option>
                                    </select>
                                    @error('decision')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    @if (! $administrativeChecklist['ready'])
                                        <div class="form-text">Persetujuan dinonaktifkan sampai seluruh checklist berstatus lengkap.</div>
                                    @endif
                                </div>
                                <div class="mb-3">
                                    <label for="administration-notes" class="form-label fw-semibold">Catatan</label>
                                    <textarea class="form-control @error('notes') is-invalid @enderror" id="administration-notes" name="notes" rows="4" maxlength="2000" placeholder="Wajib untuk perbaikan atau penolakan.">{{ old('notes') }}</textarea>
                                    @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    <div class="form-text">Catatan dapat dibaca Asesi dan tercatat pada audit trail.</div>
                                </div>
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-shield-check me-1"></i> Simpan Keputusan Administrasi
                                </button>
                            </form>
                        @else
                            <div class="alert alert-light border small mb-0">
                                Keputusan administrasi hanya tersedia saat pendaftaran berstatus Diajukan atau Dalam Peninjauan.
                            </div>
                        @endif
                    @else
                        <div class="alert alert-light border small mb-0">
                            Anda hanya dapat melihat checklist administrasi. Keputusan memerlukan kewenangan verifikasi.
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
