@extends('layouts.app')

@section('title', 'Notifikasi & Email')

@section('page-header')
    <x-page-header title="Notifikasi & Email" subtitle="Pengaturan kanal notifikasi, transport email/SMTP untuk verifikasi pendaftaran akun, serta subjek dan footer email.">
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
        <div class="col-lg-8">
            <form method="POST" action="{{ route('admin.application-settings.notification.update') }}" class="row g-3">
                @csrf
                @method('PUT')

                <div class="col-12">
                    <div class="card sim-card">
                        <div class="card-header fw-semibold"><i class="bi bi-bell me-1"></i> Preferensi Notifikasi Aplikasi</div>
                        <div class="card-body row g-3">
                            <div class="col-md-6">
                                <div class="form-check form-switch">
                                    <input type="hidden" name="email_enabled" value="0">
                                    <input class="form-check-input" type="checkbox" role="switch" id="email_enabled" name="email_enabled" value="1" @checked(old('email_enabled', $notification['email_enabled']))>
                                    <label class="form-check-label fw-semibold" for="email_enabled">Aktifkan notifikasi email</label>
                                </div>
                                <div class="form-text">Bila nonaktif, notifikasi aplikasi hanya dikirim ke kanal database.</div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check form-switch">
                                    <input type="hidden" name="database_enabled" value="0">
                                    <input class="form-check-input" type="checkbox" role="switch" id="database_enabled" name="database_enabled" value="1" @checked(old('database_enabled', $notification['database_enabled']))>
                                    <label class="form-check-label fw-semibold" for="database_enabled">Aktifkan notifikasi dalam aplikasi</label>
                                </div>
                                <div class="form-text">Notifikasi tersimpan pada lonceng aplikasi.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <div class="card sim-card">
                        <div class="card-header fw-semibold"><i class="bi bi-hdd-network me-1"></i> Transport Email (SMTP)</div>
                        <div class="card-body row g-3">
                            <div class="col-md-4">
                                <label for="mailer" class="form-label fw-semibold">Mailer</label>
                                <select id="mailer" name="mailer" class="form-select @error('mailer') is-invalid @enderror">
                                    @foreach (['smtp' => 'SMTP (kirim email nyata)', 'log' => 'Log (khusus pengembangan)', 'array' => 'Array (uji internal)'] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('mailer', $notification['mailer']) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('mailer') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-5">
                                <label for="host" class="form-label fw-semibold">Host SMTP</label>
                                <input id="host" type="text" name="host" maxlength="255" class="form-control @error('host') is-invalid @enderror" value="{{ old('host', $notification['host']) }}" placeholder="smtp.gmail.com">
                                @error('host') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-3">
                                <label for="port" class="form-label fw-semibold">Port</label>
                                <input id="port" type="number" name="port" min="1" max="65535" class="form-control @error('port') is-invalid @enderror" value="{{ old('port', $notification['port']) }}" placeholder="587">
                                @error('port') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-4">
                                <label for="encryption" class="form-label fw-semibold">Enkripsi</label>
                                <select id="encryption" name="encryption" class="form-select @error('encryption') is-invalid @enderror">
                                    @foreach (['tls' => 'TLS', 'ssl' => 'SSL', 'starttls' => 'STARTTLS', '' => 'Tanpa enkripsi'] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('encryption', $notification['encryption']) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('encryption') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-4">
                                <label for="username" class="form-label fw-semibold">Username SMTP</label>
                                <input id="username" type="text" name="username" maxlength="255" autocomplete="off" class="form-control @error('username') is-invalid @enderror" value="{{ old('username', $notification['username']) }}">
                                @error('username') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-4">
                                <label for="mail_password" class="form-label fw-semibold">Password SMTP</label>
                                <input id="mail_password" type="password" name="mail_password" maxlength="500" autocomplete="new-password" class="form-control @error('mail_password') is-invalid @enderror" placeholder="{{ $notification['password_configured'] ? 'Sudah diatur — kosongkan untuk mempertahankan' : 'Belum diatur' }}">
                                @error('mail_password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <div class="form-text">Disimpan terenkripsi dan tidak pernah ditampilkan kembali.</div>
                            </div>
                            @if ($notification['password_configured'])
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="clear_mail_password" name="clear_mail_password" value="1" @checked(old('clear_mail_password'))>
                                        <label class="form-check-label small" for="clear_mail_password">Hapus password SMTP yang tersimpan</label>
                                    </div>
                                </div>
                            @endif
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
                            <div class="col-md-5">
                                <label for="subject_prefix" class="form-label fw-semibold">Prefix Subjek Email</label>
                                <input id="subject_prefix" type="text" name="subject_prefix" maxlength="80" required class="form-control @error('subject_prefix') is-invalid @enderror" value="{{ old('subject_prefix', $notification['subject_prefix']) }}">
                                @error('subject_prefix') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-7">
                                <label for="email_footer" class="form-label fw-semibold">Footer Email</label>
                                <input id="email_footer" type="text" name="email_footer" maxlength="500" required class="form-control @error('email_footer') is-invalid @enderror" value="{{ old('email_footer', $notification['email_footer']) }}">
                                @error('email_footer') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <div class="card sim-card">
                        <div class="card-header fw-semibold"><i class="bi bi-envelope-check me-1"></i> Email Verifikasi Pendaftaran Akun</div>
                        <div class="card-body row g-3">
                            <div class="col-md-4">
                                <label for="registration_verification_hours" class="form-label fw-semibold">Masa Berlaku Tautan (jam)</label>
                                <input id="registration_verification_hours" type="number" name="registration_verification_hours" min="1" max="720" class="form-control @error('registration_verification_hours') is-invalid @enderror" value="{{ old('registration_verification_hours', $notification['registration_verification_hours']) }}">
                                @error('registration_verification_hours') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <div class="form-text">Berlaku untuk pendaftaran baru dan pengiriman ulang email verifikasi.</div>
                            </div>
                            <div class="col-md-8">
                                <label for="registration_email_subject" class="form-label fw-semibold">Subjek Email Verifikasi</label>
                                <input id="registration_email_subject" type="text" name="registration_email_subject" maxlength="150" class="form-control @error('registration_email_subject') is-invalid @enderror" value="{{ old('registration_email_subject', $notification['registration_email_subject']) }}">
                                @error('registration_email_subject') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <div class="form-text">Prefix subjek di atas akan ditambahkan otomatis bila diisi.</div>
                            </div>
                            <div class="col-12">
                                <label for="registration_email_intro" class="form-label fw-semibold">Pembuka Email Verifikasi</label>
                                <textarea id="registration_email_intro" name="registration_email_intro" rows="3" maxlength="2000" class="form-control @error('registration_email_intro') is-invalid @enderror">{{ old('registration_email_intro', $notification['registration_email_intro']) }}</textarea>
                                @error('registration_email_intro') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <div class="form-text">Tautan verifikasi, batas waktu, dan catatan keamanan ditambahkan otomatis oleh sistem.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <div class="card sim-card">
                        <div class="card-header fw-semibold"><i class="bi bi-person-badge me-1"></i> Email Verifikasi Pendaftaran Akun Asesor</div>
                        <div class="card-body row g-3">
                            <div class="col-12">
                                <div class="small text-muted">
                                    Masa berlaku tautan mengikuti pengaturan <strong>Masa Berlaku Tautan (jam)</strong> di atas.
                                </div>
                            </div>
                            <div class="col-12">
                                <label for="assessor_registration_email_subject" class="form-label fw-semibold">Subjek Email Verifikasi Asesor</label>
                                <input id="assessor_registration_email_subject" type="text" name="assessor_registration_email_subject" maxlength="150" class="form-control @error('assessor_registration_email_subject') is-invalid @enderror" value="{{ old('assessor_registration_email_subject', $notification['assessor_registration_email_subject']) }}">
                                @error('assessor_registration_email_subject') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <div class="form-text">Prefix subjek di atas akan ditambahkan otomatis bila diisi.</div>
                            </div>
                            <div class="col-12">
                                <label for="assessor_registration_email_intro" class="form-label fw-semibold">Pembuka Email Verifikasi Asesor</label>
                                <textarea id="assessor_registration_email_intro" name="assessor_registration_email_intro" rows="3" maxlength="2000" class="form-control @error('assessor_registration_email_intro') is-invalid @enderror">{{ old('assessor_registration_email_intro', $notification['assessor_registration_email_intro']) }}</textarea>
                                @error('assessor_registration_email_intro') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <div class="form-text">Tautan verifikasi, batas waktu, dan catatan keamanan ditambahkan otomatis oleh sistem.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Pengaturan</button>
                </div>
            </form>
        </div>

        <div class="col-lg-4">
            <div class="card sim-card">
                <div class="card-header fw-semibold"><i class="bi bi-info-circle me-1"></i> Status Transport Aktif</div>
                <div class="card-body small">
                    <dl class="row mb-0">
                        <dt class="col-5">Mailer</dt><dd class="col-7"><code>{{ $mailer }}</code></dd>
                        <dt class="col-5">Host SMTP</dt><dd class="col-7">{{ $host !== '' ? $host : '-' }}</dd>
                        <dt class="col-5">Port</dt><dd class="col-7">{{ $port !== '' ? $port : '-' }}</dd>
                        <dt class="col-5">Enkripsi</dt><dd class="col-7">{{ $encryption !== '' ? $encryption : '-' }}</dd>
                        <dt class="col-5">Username</dt><dd class="col-7">{{ $usernameConfigured ? 'Terkonfigurasi' : 'Tidak dikonfigurasi' }}</dd>
                        <dt class="col-5">Password SMTP</dt><dd class="col-7">{{ $passwordConfigured ? 'Tersimpan terenkripsi' : 'Belum diatur' }}</dd>
                        <dt class="col-5">Koneksi Queue</dt><dd class="col-7"><code>{{ $queueConnection }}</code></dd>
                    </dl>
                    <hr>
                    <p class="text-muted mb-0">
                        Kredensial SMTP disimpan terenkripsi pada database dan hanya diterapkan pada runtime aplikasi.
                        Gunakan mailer <code>log</code> untuk pengembangan lokal; gunakan <code>smtp</code> agar email verifikasi benar-benar terkirim.
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
