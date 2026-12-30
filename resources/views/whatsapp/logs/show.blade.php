@extends('layouts.app')

@section('title', 'Detail Notifikasi WhatsApp')

@section('page-header')
    <x-page-header :title="'Pesan WhatsApp — '.($log->applicant?->name ?? 'Asesi')" subtitle="Periksa pesan, buka WhatsApp Click-to-Chat, lalu konfirmasi manual bila pesan telah dikirim dari perangkat Anda.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'WhatsApp', 'url' => route('whatsapp.dashboard')],
                ['label' => 'Riwayat', 'url' => route('whatsapp.history.index')],
                ['label' => 'Detail Pesan'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('whatsapp.history.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Riwayat</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('whatsapp._nav')

    @if ($errors->any())
        <div class="alert alert-danger small">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card sim-card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-semibold"><i class="bi bi-chat-square-text me-1"></i> Pesan WhatsApp</span>
                    <span class="badge text-bg-{{ $log->status?->badgeClass() ?? 'secondary' }}">{{ $log->status?->label() ?? '-' }}</span>
                </div>
                <div class="card-body">
                    <div class="alert alert-secondary small">
                        <i class="bi bi-shield-exclamation me-1"></i>
                        <strong>Click-to-Chat:</strong> tautan <code>https://wa.me</code> membuka aplikasi/web WhatsApp dengan pesan yang sudah terisi.
                        WhatsApp <strong>tidak dipaksa</strong> mengirim dari nomor pengirim yang tercatat di aplikasi; pastikan Anda membuka tautan dari akun/perangkat yang benar.
                        Aplikasi tidak memakai API/gateway WhatsApp.
                    </div>

                    @if ($whatsappUrl)
                        <div class="mb-3 small">
                            <label class="form-label fw-semibold mb-1">Tautan Click-to-Chat (HTTPS, URL-encoded)</label>
                            <div class="border rounded p-2 bg-light text-break">
                                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="font-monospace small">{{ $whatsappUrl }}</a>
                            </div>
                        </div>
                    @else
                        <div class="alert alert-warning small">Nomor tujuan atau isi pesan tidak valid untuk membentuk tautan WhatsApp.</div>
                    @endif

                    @if ($canEditMessage)
                        <form method="POST" action="{{ route('whatsapp.logs.update', $log) }}" class="mb-3">
                            @csrf
                            @method('PUT')
                            <label for="message_body" class="form-label fw-semibold">Isi Pesan (dapat diedit)</label>
                            <textarea id="message_body" name="message" rows="12" maxlength="5000" class="form-control font-monospace @error('message') is-invalid @enderror">{{ old('message', $log->message_body) }}</textarea>
                            @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Placeholder pada pesan yang diedit akan diganti dengan data aktual pendaftaran saat disimpan.</div>
                            <button type="submit" class="btn btn-outline-primary btn-sm mt-2"><i class="bi bi-save me-1"></i> Simpan Perubahan Pesan</button>
                        </form>
                    @else
                        <div class="mb-3">
                            <div class="fw-semibold small mb-1">Isi Pesan (snapshot)</div>
                            <pre class="border rounded p-3 bg-light small mb-0" style="white-space: pre-wrap;">{{ $log->message_body }}</pre>
                        </div>
                    @endif

                    @if ($canOpen)
                        <div class="card border-primary mb-3">
                            <div class="card-header bg-primary-subtle fw-semibold"><i class="bi bi-whatsapp me-1"></i> Buka WhatsApp</div>
                            <div class="card-body">
                                <form method="POST" action="{{ route('whatsapp.logs.open', $log) }}">
                                    @csrf
                                    @if ($canEditMessage)
                                        <label for="open_message" class="form-label small fw-semibold">Pesan yang akan dibuka (opsional diedit)</label>
                                        <textarea id="open_message" name="message" rows="8" maxlength="5000" class="form-control font-monospace mb-2">{{ old('message', $log->message_body) }}</textarea>
                                    @endif
                                    <p class="small text-muted mb-2">
                                        Sistem akan mencatat status <strong>WhatsApp Dibuka</strong> dan waktu pembukaan, lalu mengarahkan Anda ke <code>https://wa.me</code>.
                                    </p>
                                    <button type="submit" class="btn btn-success" @disabled(! $whatsappUrl)>
                                        <i class="bi bi-box-arrow-up-right me-1"></i> Buka WhatsApp
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endif

                    @if ($canConfirm)
                        <div class="card border-success">
                            <div class="card-header bg-success-subtle fw-semibold"><i class="bi bi-check2-circle me-1"></i> Konfirmasi Manual Pengiriman</div>
                            <div class="card-body">
                                <p class="small text-muted">
                                    Centang pernyataan ini hanya setelah Anda benar-benar menekan tombol kirim di WhatsApp pada perangkat/akun pengirim.
                                    Status <strong>Konfirmasi Manual</strong> bukan bukti pengiriman atau penerimaan dari server WhatsApp.
                                </p>
                                <form method="POST" action="{{ route('whatsapp.logs.confirm', $log) }}">
                                    @csrf
                                    <div class="mb-2">
                                        <label for="confirmation_note" class="form-label small fw-semibold">Catatan Konfirmasi (opsional)</label>
                                        <textarea id="confirmation_note" name="confirmation_note" rows="2" maxlength="1000" class="form-control form-control-sm">{{ old('confirmation_note', $log->confirmation_note) }}</textarea>
                                    </div>
                                    <div class="form-check mb-3">
                                        <input type="checkbox" class="form-check-input @error('confirmed') is-invalid @enderror" id="confirmed" name="confirmed" value="1" @checked(old('confirmed')) required>
                                        <label class="form-check-label small" for="confirmed">
                                            Saya menyatakan pesan WhatsApp ini sudah saya kirim secara manual dari akun/perangkat pengirim.
                                        </label>
                                        @error('confirmed')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <button type="submit" class="btn btn-success"><i class="bi bi-check2-all me-1"></i> Simpan Konfirmasi Manual</button>
                                </form>
                            </div>
                        </div>
                    @endif

                    @if ($canCancel)
                        <div class="card border-secondary mt-3">
                            <div class="card-header fw-semibold"><i class="bi bi-x-circle me-1"></i> Batalkan Notifikasi</div>
                            <div class="card-body">
                                <form method="POST" action="{{ route('whatsapp.logs.cancel', $log) }}" class="row g-2 align-items-end">
                                    @csrf
                                    <div class="col-md-9">
                                        <label for="cancel_reason" class="form-label small fw-semibold">Alasan Pembatalan (opsional)</label>
                                        <input type="text" id="cancel_reason" name="reason" maxlength="1000" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-md-3">
                                        <button type="submit" class="btn btn-outline-danger btn-sm w-100"><i class="bi bi-x-lg me-1"></i> Batalkan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card sim-card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-person-badge me-1"></i> Pengirim (Snapshot)</div>
                <div class="card-body small">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Nama</span><span class="fw-semibold">{{ $log->metadata['sender_name'] ?? $log->sender?->name ?? '-' }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Peran</span><span>{{ $log->senderRoleLabel() }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Nomor</span><span class="font-monospace">{{ $log->sender_phone_snapshot ? '+'.$log->sender_phone_snapshot : '-' }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Sumber</span><span>{{ $log->metadata['sender_source'] ?? '-' }}</span></div>
                    @if ($log->assessor)
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Profil Asesor</span><span>{{ $log->assessor->displayName() }}</span></div>
                    @endif
                </div>
            </div>

            <div class="card sim-card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-person-vcard me-1"></i> Penerima (Snapshot)</div>
                <div class="card-body small">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Nama</span><span class="fw-semibold">{{ $log->applicant?->name ?? ($log->metadata['recipient_name'] ?? '-') }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Nomor</span><span class="font-monospace">{{ $log->recipient_phone_snapshot ? '+'.$log->recipient_phone_snapshot : '-' }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Sumber</span><span>{{ $log->metadata['recipient_source'] ?? '-' }}</span></div>
                </div>
            </div>

            <div class="card sim-card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-clipboard-check me-1"></i> Pendaftaran &amp; Template</div>
                <div class="card-body small">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Pendaftaran</span><span class="font-monospace">{{ $log->registration?->registration_number ?? ($log->metadata['registration_number'] ?? '-') }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Skema</span><span class="text-end">{{ $log->registration?->scheme?->name ?? ($log->metadata['scheme_name'] ?? '-') }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">TUK</span><span class="text-end">{{ $log->registration?->tuk?->name ?? ($log->metadata['tuk_name'] ?? '-') }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Template</span><span class="text-end">{{ $log->template?->name ?? ($log->metadata['template_name'] ?? '-') }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Kategori</span><span>{{ \App\Modules\WhatsAppNotification\Enums\WhatsAppTemplateCategory::labelFor($log->template?->category ?? ($log->metadata['template_category'] ?? null)) }}</span></div>
                </div>
            </div>

            <div class="card sim-card">
                <div class="card-header fw-semibold"><i class="bi bi-clock-history me-1"></i> Jejak Waktu</div>
                <div class="card-body small">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Dibuat</span><span>{{ $log->created_at?->format('d-m-Y H:i:s') ?? '-' }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Disiapkan</span><span>{{ $log->prepared_at?->format('d-m-Y H:i:s') ?? '-' }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Dibuka WhatsApp</span><span>{{ $log->opened_at?->format('d-m-Y H:i:s') ?? '-' }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Konfirmasi Manual</span><span>{{ $log->confirmed_sent_at?->format('d-m-Y H:i:s') ?? '-' }}</span></div>
                    @if ($log->confirmation_note)
                        <div class="pt-2 border-top mt-2">
                            <div class="text-muted">Catatan Konfirmasi</div>
                            <div>{{ $log->confirmation_note }}</div>
                        </div>
                    @endif
                    @if (! empty($log->metadata['cancellation_reason']))
                        <div class="pt-2 border-top mt-2">
                            <div class="text-muted">Alasan Pembatalan</div>
                            <div>{{ $log->metadata['cancellation_reason'] }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
