@extends('layouts.app')

@section('title', 'Notifikasi & Email')

@section('page-header')
    <x-page-header title="Notifikasi & Email" subtitle="Kanal notifikasi aplikasi, pengirim email, prefix subjek, dan footer email. Kredensial SMTP tetap hanya dibaca dari environment server.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Pengaturan Aplikasi', 'url' => route('admin.application-settings.dashboard')],
                ['label' => 'Notifikasi & Email'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    @include('application-settings._nav')
    @include('components.flash')

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card sim-card">
                <div class="card-header fw-semibold"><i class="bi bi-envelope me-1"></i> Preferensi Notifikasi Aplikasi</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.application-settings.notification.update') }}" class="row g-3">
                        @csrf
                        @method('PUT')

                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input type="hidden" name="email_enabled" value="0">
                                <input class="form-check-input" type="checkbox" role="switch" id="email_enabled" name="email_enabled" value="1" @checked(old('email_enabled', $notification['email_enabled']))>
                                <label class="form-check-label fw-semibold" for="email_enabled">Aktifkan notifikasi email</label>
                            </div>
                            <div class="form-text">Bila nonaktif, notifikasi hanya dikirim ke kanal database.</div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input type="hidden" name="database_enabled" value="0">
                                <input class="form-check-input" type="checkbox" role="switch" id="database_enabled" name="database_enabled" value="1" @checked(old('database_enabled', $notification['database_enabled']))>
                                <label class="form-check-label fw-semibold" for="database_enabled">Aktifkan notifikasi dalam aplikasi</label>
                            </div>
                            <div class="form-text">Notifikasi tersimpan pada lonceng aplikasi.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="mail_from_name" class="form-label fw-semibold">Nama Pengirim Email</label>
                            <input id="mail_from_name" type="text" name="mail_from_name" maxlength="100" required class="form-control @error('mail_from_name') is-invalid @enderror" value="{{ old('mail_from_name', $notification['mail_from_name']) }}">
                            @error('mail_from_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="mail_from_address" class="form-label fw-semibold">Alamat Pengirim Email</label>
                            <input id="mail_from_address" type="email" name="mail_from_address" maxlength="150" required class="form-control @error('mail_from_address') is-invalid @enderror" value="{{ old('mail_from_address', $notification['mail_from_address']) }}">
                            @error('mail_from_address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <label for="subject_prefix" class="form-label fw-semibold">Prefix Subjek Email</label>
                            <input id="subject_prefix" type="text" name="subject_prefix" maxlength="80" required class="form-control @error('subject_prefix') is-invalid @enderror" value="{{ old('subject_prefix', $notification['subject_prefix']) }}">
                            @error('subject_prefix') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <label for="email_footer" class="form-label fw-semibold">Footer Email</label>
                            <textarea id="email_footer" name="email_footer" rows="2" maxlength="500" required class="form-control @error('email_footer') is-invalid @enderror">{{ old('email_footer', $notification['email_footer']) }}</textarea>
                            @error('email_footer') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Pengaturan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card sim-card">
                <div class="card-header fw-semibold"><i class="bi bi-hdd-network me-1"></i> Status Transport Email (Read-only)</div>
                <div class="card-body small">
                    <dl class="row mb-0">
                        <dt class="col-5">Mailer</dt><dd class="col-7"><code>{{ $mailer }}</code></dd>
                        <dt class="col-5">Host SMTP</dt><dd class="col-7">{{ $host !== '' ? $host : '-' }}</dd>
                        <dt class="col-5">Port</dt><dd class="col-7">{{ $port !== '' ? $port : '-' }}</dd>
                        <dt class="col-5">Enkripsi</dt><dd class="col-7">{{ $encryption !== '' ? $encryption : '-' }}</dd>
                        <dt class="col-5">Kredensial</dt><dd class="col-7">{{ $usernameConfigured ? 'Terkonfigurasi di environment' : 'Tidak dikonfigurasi' }}</dd>
                        <dt class="col-5">Koneksi Queue</dt><dd class="col-7"><code>{{ $queueConnection }}</code></dd>
                    </dl>
                    <hr>
                    <p class="text-muted mb-0">Kredensial SMTP, API key, dan password tidak pernah disimpan di database atau ditampilkan pada layar ini. Notifikasi email dikirim melalui queue Laravel.</p>
                </div>
            </div>
        </div>
    </div>
@endsection
