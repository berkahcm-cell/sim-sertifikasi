@extends('layouts.app')

@section('title', 'Detail Pendaftaran Akun Asesor')

@section('page-header')
    <x-page-header title="Detail Pendaftaran Akun Asesor" subtitle="Periksa data pemohon dan lakukan verifikasi atau tindak lanjut.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Verifikasi Pendaftaran Akun Asesor', 'url' => route('assessor-registrations.index')],
                ['label' => $registration->name],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('assessor-registrations.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('components.flash')

    @if ($errors->has('verification'))
        <div class="alert alert-danger small" role="alert">
            <i class="bi bi-exclamation-octagon-fill me-1"></i> {{ $errors->first('verification') }}
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card sim-card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span class="fw-semibold"><i class="bi bi-person-lines-fill me-1"></i> Data Pemohon</span>
                    <span class="badge text-bg-{{ $registration->statusBadgeClass() }}">{{ $registration->statusLabel() }}</span>
                </div>
                <div class="card-body">
                    <dl class="row mb-0 small">
                        <dt class="col-sm-4">Nama Lengkap</dt>
                        <dd class="col-sm-8">{{ $registration->name }}</dd>
                        <dt class="col-sm-4">Gelar</dt>
                        <dd class="col-sm-8">{{ $registration->title ?: '-' }}</dd>
                        <dt class="col-sm-4">NIK</dt>
                        <dd class="col-sm-8 font-monospace">{{ $registration->national_id }}</dd>
                        <dt class="col-sm-4">Bidang Kompetensi</dt>
                        <dd class="col-sm-8">{{ $registration->competency_field ?: '-' }}</dd>
                        <dt class="col-sm-4">Nomor Sertifikat Asesor</dt>
                        <dd class="col-sm-8">{{ $registration->certificate_number ?: '-' }}</dd>
                        <dt class="col-sm-4">Email</dt>
                        <dd class="col-sm-8">{{ $registration->email }}</dd>
                        <dt class="col-sm-4">Nomor HP</dt>
                        <dd class="col-sm-8">{{ $registration->phone }}</dd>
                        <dt class="col-sm-4">Alamat</dt>
                        <dd class="col-sm-8">{{ $registration->address }}</dd>
                        <dt class="col-sm-4">Nomor Registrasi</dt>
                        <dd class="col-sm-8 font-monospace">{{ $registration->uuid }}</dd>
                        <dt class="col-sm-4">Terdaftar</dt>
                        <dd class="col-sm-8">{{ $registration->created_at?->format('d-m-Y H:i') }} (Asia/Jakarta)</dd>
                        <dt class="col-sm-4">Persetujuan Syarat</dt>
                        <dd class="col-sm-8">{{ $registration->terms_accepted_at?->format('d-m-Y H:i') ?? '-' }}</dd>
                    </dl>
                </div>
            </div>

            <div class="card sim-card mt-3">
                <div class="card-header fw-semibold"><i class="bi bi-clock-history me-1"></i> Jejak Verifikasi</div>
                <div class="card-body">
                    <dl class="row mb-0 small">
                        <dt class="col-sm-4">Status</dt>
                        <dd class="col-sm-8">{{ $registration->statusLabel() }}</dd>
                        <dt class="col-sm-4">Email Verifikasi Terakhir</dt>
                        <dd class="col-sm-8">{{ $registration->verification_sent_at?->format('d-m-Y H:i') ?? 'Belum terkirim' }}</dd>
                        <dt class="col-sm-4">Batas Verifikasi</dt>
                        <dd class="col-sm-8">{{ $registration->expires_at?->format('d-m-Y H:i') ?? '-' }}</dd>
                        <dt class="col-sm-4">Dikirim Ulang</dt>
                        <dd class="col-sm-8">{{ $registration->resend_count }} kali</dd>
                        <dt class="col-sm-4">Diverifikasi Pada</dt>
                        <dd class="col-sm-8">{{ $registration->verified_at?->format('d-m-Y H:i') ?? '-' }}</dd>
                        <dt class="col-sm-4">Metode Verifikasi</dt>
                        <dd class="col-sm-8">
                            @if ($registration->verification_method === 'admin')
                                Verifikasi manual admin
                                @if ($registration->verifier)
                                    oleh {{ $registration->verifier->name }}
                                @endif
                            @elseif ($registration->verification_method === 'email_link')
                                Tautan verifikasi email
                            @else
                                -
                            @endif
                        </dd>
                        @if ($registration->rejected_at)
                            <dt class="col-sm-4">Ditolak Pada</dt>
                            <dd class="col-sm-8">{{ $registration->rejected_at->format('d-m-Y H:i') }}</dd>
                            <dt class="col-sm-4">Ditolak Oleh</dt>
                            <dd class="col-sm-8">{{ $registration->rejecter?->name ?? '-' }}</dd>
                            <dt class="col-sm-4">Alasan Penolakan</dt>
                            <dd class="col-sm-8">{{ $registration->rejection_reason ?? '-' }}</dd>
                        @endif
                        @if ($registration->user || $registration->assessor)
                            <dt class="col-sm-4">Akun Terhubung</dt>
                            <dd class="col-sm-8">
                                @if ($registration->assessor)
                                    @can('assessors.view')
                                        <a href="{{ route('assessors.show', $registration->assessor) }}" class="text-decoration-none">
                                            {{ $registration->assessor->name }} ({{ $registration->assessor->registration_number }})
                                        </a>
                                    @else
                                        {{ $registration->assessor->name }} ({{ $registration->assessor->registration_number }})
                                    @endcan
                                @elseif ($registration->user)
                                    {{ $registration->user->name }} ({{ $registration->user->email }})
                                @endif
                            </dd>
                        @endif
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card sim-card">
                <div class="card-header fw-semibold"><i class="bi bi-shield-check me-1"></i> Tindakan Verifikasi</div>
                <div class="card-body">
                    @if ($registration->isVerified())
                        <div class="alert alert-success small mb-0">
                            Pendaftaran ini sudah terverifikasi dan akun Asesor sudah aktif.
                        </div>
                    @elseif ($registration->isRejected())
                        <div class="alert alert-danger small mb-0">
                            Pendaftaran ini telah ditolak. Alasan: {{ $registration->rejection_reason }}
                        </div>
                    @else
                        @if ($registration->isExpired())
                            <div class="alert alert-warning small">
                                Batas waktu verifikasi sudah lewat. Kirim ulang email verifikasi untuk memperpanjang tautan sebelum memverifikasi.
                            </div>
                        @else
                            <p class="small text-muted">
                                Pastikan data pemohon sesuai. Verifikasi manual akan membuat akun role asesor dan profil Asesor aktif tanpa menunggu klik tautan email.
                            </p>
                        @endif

                        @if ($canVerify && ! $registration->isExpired())
                            <form method="POST" action="{{ route('assessor-registrations.verify', $registration) }}" class="mb-3"
                                  onsubmit="return confirm('Verifikasi dan aktifkan akun {{ $registration->name }}?');">
                                @csrf
                                <button type="submit" class="btn btn-success w-100">
                                    <i class="bi bi-check2-circle me-1"></i> Verifikasi &amp; Aktifkan Akun
                                </button>
                            </form>
                        @endif

                        @if ($canResend)
                            <form method="POST" action="{{ route('assessor-registrations.resend', $registration) }}" class="mb-3">
                                @csrf
                                <button type="submit" class="btn btn-outline-primary w-100">
                                    <i class="bi bi-envelope-arrow-up me-1"></i> Kirim Ulang Email Verifikasi
                                </button>
                            </form>
                        @endif

                        @if ($canReject)
                            <hr>
                            <form method="POST" action="{{ route('assessor-registrations.reject', $registration) }}"
                                  onsubmit="return confirm('Tolak pendaftaran akun ini?');">
                                @csrf
                                <label for="reason" class="form-label fw-semibold small">Alasan Penolakan</label>
                                <textarea id="reason" name="reason" rows="3" maxlength="1000" required
                                          class="form-control @error('reason') is-invalid @enderror"
                                          placeholder="Contoh: data identitas tidak valid atau duplikat.">{{ old('reason') }}</textarea>
                                @error('reason') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <button type="submit" class="btn btn-outline-danger w-100 mt-2">
                                    <i class="bi bi-x-circle me-1"></i> Tolak Pendaftaran
                                </button>
                            </form>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
