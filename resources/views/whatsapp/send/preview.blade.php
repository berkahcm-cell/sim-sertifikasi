@extends('layouts.app')

@section('title', 'Pratinjau Notifikasi WhatsApp')

@section('page-header')
    <x-page-header :title="'Pratinjau Notifikasi — '.$registration->displayNumber()" subtitle="Periksa data pengirim, penerima, progress sertifikasi, dan pesan sebelum menyiapkan notifikasi Click-to-Chat.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Kirim Notifikasi', 'url' => route('whatsapp.send.index')],
                ['label' => 'Pratinjau'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('whatsapp.send.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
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
        <div class="col-lg-5">
            <div class="card sim-card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-person-badge me-1"></i> Pengirim</div>
                <div class="card-body small">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Nama</span><span class="fw-semibold">{{ $sender['name'] }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Peran</span><span>{{ $sender['role_label'] }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Nomor</span><span class="font-monospace">{{ $sender['phone'] ? '+'.$sender['phone'] : '-' }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Sumber</span><span>{{ $sender['source'] }}</span></div>
                    @if (! $sender['valid'])
                        <div class="alert alert-warning small mt-2 mb-0">{{ $sender['warning'] }}</div>
                    @endif
                </div>
            </div>

            <div class="card sim-card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-person-vcard me-1"></i> Penerima (Asesi)</div>
                <div class="card-body small">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Nama</span><span class="fw-semibold">{{ $recipient['name'] }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Nomor</span><span class="font-monospace">{{ $recipient['phone'] ? '+'.$recipient['phone'] : '-' }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Sumber</span><span>{{ $recipient['source'] }}</span></div>
                    @if (! $recipient['valid'])
                        <div class="alert alert-warning small mt-2 mb-0">{{ $recipient['warning'] }}</div>
                    @endif
                </div>
            </div>

            <div class="card sim-card">
                <div class="card-header fw-semibold"><i class="bi bi-clipboard-data me-1"></i> Ringkasan Pendaftaran</div>
                <div class="card-body small">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Nomor</span><span class="font-monospace">{{ $registration->displayNumber() }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Skema</span><span>{{ $registration->scheme?->name ?? '-' }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Mitra</span><span>{{ $registration->mitra?->name ?? '-' }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">TUK</span><span>{{ $registration->tuk?->name ?? '-' }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Status</span><span>{{ $registration->status?->label() ?? '-' }}</span></div>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card sim-card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-chat-square-text me-1"></i> Pesan WhatsApp</div>
                <div class="card-body">
                    <form method="GET" action="{{ route('whatsapp.send.preview', $registration) }}" class="row g-2 align-items-end mb-3">
                        <div class="col-md-8">
                            <label for="preview_template_id" class="form-label small fw-semibold">Pilih Template untuk Pratinjau</label>
                            <select id="preview_template_id" name="template_id" class="form-select form-select-sm" onchange="this.form.submit()">
                                @forelse ($templates as $template)
                                    <option value="{{ $template->id }}" @selected($selectedTemplate && $selectedTemplate->id === $template->id)>
                                        [{{ \App\Modules\WhatsAppNotification\Enums\WhatsAppTemplateCategory::labelFor($template->category) }}] {{ $template->name }}
                                    </option>
                                @empty
                                    <option value="">Belum ada template aktif</option>
                                @endforelse
                            </select>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-outline-secondary btn-sm w-100"><i class="bi bi-arrow-repeat me-1"></i> Muat Pratinjau</button>
                        </div>
                    </form>

                    @if ($placeholderError)
                        <div class="alert alert-warning small">{{ $placeholderError }}</div>
                    @endif

                    @if ($selectedTemplate && $sender['valid'] && $recipient['valid'])
                        <form method="POST" action="{{ route('whatsapp.send.store') }}">
                            @csrf
                            <input type="hidden" name="registration_id" value="{{ $registration->id }}">
                            <input type="hidden" name="template_id" value="{{ $selectedTemplate->id }}">

                            <div class="mb-2 small text-muted">
                                Template: <strong>{{ $selectedTemplate->name }}</strong>
                                @if ($selectedTemplate->subject) &middot; Subjek: {{ $selectedTemplate->subject }} @endif
                            </div>
                            <label for="preview_message" class="form-label small fw-semibold">Pesan (dapat diedit sebelum disiapkan)</label>
                            <textarea id="preview_message" name="message" rows="12" maxlength="5000" class="form-control font-monospace @error('message') is-invalid @enderror">{{ old('message', $previewMessage) }}</textarea>
                            <div class="form-text">Placeholder yang dikenali akan diganti dengan data aktual saat pesan disiapkan. Anda juga dapat mengedit teks bebas di sini.</div>

                            <div class="form-check small mt-3">
                                <input type="checkbox" class="form-check-input" id="preview_save_draft" name="save_draft" value="1" @checked(old('save_draft'))>
                                <label class="form-check-label" for="preview_save_draft">Simpan sebagai draft</label>
                            </div>

                            <button type="submit" class="btn btn-primary mt-3">
                                <i class="bi bi-send me-1"></i> Siapkan Pesan & Lanjut ke Halaman WhatsApp
                            </button>
                        </form>
                    @elseif (! $selectedTemplate)
                        <div class="alert alert-warning small mb-0">Belum ada template pesan aktif. Hubungi Admin LSP untuk mengaktifkan template.</div>
                    @else
                        <div class="alert alert-warning small mb-0">Lengkapi nomor pengirim/penerima yang valid sebelum menyiapkan notifikasi.</div>
                    @endif
                </div>
            </div>

            <div class="card sim-card">
                <div class="card-body p-0">
                    @include('whatsapp._progress_card', [
                        'progress' => $progress,
                        'registration' => $registration,
                        'progressShowUrl' => route('whatsapp.progress.show', $registration),
                    ])
                </div>
            </div>
        </div>
    </div>
@endsection
