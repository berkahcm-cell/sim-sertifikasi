@extends('layouts.app')

@section('title', 'Kirim Notifikasi WhatsApp')

@section('page-header')
    <x-page-header title="Kirim Notifikasi WhatsApp" subtitle="Siapkan pesan Click-to-Chat untuk satu atau beberapa asesi. Setiap penerima diproses terpisah dan tidak ada broadcast otomatis.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'WhatsApp', 'url' => route('whatsapp.dashboard')],
                ['label' => 'Kirim Notifikasi'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    @include('whatsapp._nav')

    @if (! $senderProfile['valid'])
        <div class="alert alert-warning small" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            {{ $senderProfile['warning'] }}
            <a href="{{ route('whatsapp.sender.edit') }}" class="alert-link ms-1">Atur nomor pengirim</a>
        </div>
    @else
        <div class="alert alert-light border small" role="alert">
            <i class="bi bi-person-check me-1"></i>
            Pengirim: <strong>{{ $senderProfile['name'] }}</strong> ({{ $senderProfile['role_label'] }})
            &middot; Nomor: <span class="font-monospace">+{{ $senderProfile['phone'] }}</span>
            &middot; Sumber: {{ $senderProfile['source'] }}
            @if ($canSendAssessor)
                <span class="badge text-bg-info ms-1">Hanya asesi yang ditugaskan</span>
            @endif
        </div>
    @endif

    @if (session('batch_errors'))
        <div class="alert alert-warning small" role="alert">
            <div class="fw-semibold"><i class="bi bi-exclamation-triangle me-1"></i> Sebagian penerima tidak dapat diproses:</div>
            <ul class="mb-0 ps-3">
                @foreach (session('batch_errors') as $id => $message)
                    <li>Pendaftaran #{{ $id }}: {{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($batchLogs->isNotEmpty())
        <div class="card sim-card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-collection me-1"></i> Hasil Penyiapan Batch</span>
                <span class="badge text-bg-info">{{ $batchLogs->count() }} penerima</span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Penerima</th>
                            <th>Nomor Tujuan</th>
                            <th>Pendaftaran</th>
                            <th>Template</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($batchLogs as $log)
                            <tr>
                                <td class="small">{{ $log->applicant?->name ?? '-' }}</td>
                                <td class="small font-monospace">{{ $log->recipient_phone_snapshot ? '+'.$log->recipient_phone_snapshot : '-' }}</td>
                                <td class="small font-monospace">{{ $log->registration?->registration_number ?? '-' }}</td>
                                <td class="small">{{ $log->template?->name ?? '-' }}</td>
                                <td><span class="badge text-bg-{{ $log->status?->badgeClass() ?? 'secondary' }}">{{ $log->status?->label() ?? '-' }}</span></td>
                                <td class="text-end">
                                    <a href="{{ route('whatsapp.logs.show', $log) }}" class="btn btn-outline-primary btn-sm">Buka Halaman Pesan</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-footer small text-muted">
                Setiap penerima memiliki halaman pesan sendiri untuk membuka WhatsApp dan konfirmasi manual. Tidak ada pengiriman otomatis.
            </div>
        </div>
    @endif

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('whatsapp.send.index') }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label for="send_search" class="form-label small fw-semibold mb-1">Cari Asesi / Nomor Pendaftaran</label>
                    <input type="text" id="send_search" name="search" value="{{ $filters['search'] ?? '' }}" maxlength="150" class="form-control form-control-sm" placeholder="Nama atau nomor pendaftaran">
                </div>
                <div class="col-md-2">
                    <label for="send_status" class="form-label small fw-semibold mb-1">Status Pendaftaran</label>
                    <select id="send_status" name="status" class="form-select form-select-sm">
                        <option value="">Semua</option>
                        @foreach ($statusOptions as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="send_scheme" class="form-label small fw-semibold mb-1">Skema</label>
                    <select id="send_scheme" name="scheme_id" class="form-select form-select-sm">
                        <option value="">Semua Skema</option>
                        @foreach ($schemeOptions as $value => $label)
                            <option value="{{ $value }}" @selected((string) ($filters['scheme_id'] ?? '') === (string) $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="send_tuk" class="form-label small fw-semibold mb-1">TUK</label>
                    <select id="send_tuk" name="tuk_id" class="form-select form-select-sm">
                        <option value="">Semua TUK</option>
                        @foreach ($tukOptions as $value => $label)
                            <option value="{{ $value }}" @selected((string) ($filters['tuk_id'] ?? '') === (string) $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i> Terapkan Filter</button>
                    <a href="{{ route('whatsapp.send.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>
    </div>

    @if ($templates->isEmpty())
        <div class="alert alert-warning">
            Belum ada template pesan WhatsApp aktif. @if (auth()->user()?->can('whatsapp.template.manage'))<a href="{{ route('whatsapp.templates.create') }}" class="alert-link">Buat template</a>.@endif
        </div>
    @else
        <form method="POST" action="{{ route('whatsapp.send.store') }}" id="waSendForm">
            @csrf
            <div class="card sim-card">
                <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
                    <span class="fw-semibold"><i class="bi bi-people me-1"></i> Daftar Penerima yang Dapat Dihubungi</span>
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <label for="template_id" class="small fw-semibold mb-0">Template Pesan</label>
                        <select id="template_id" name="template_id" class="form-select form-select-sm" style="min-width: 260px;" required>
                            <option value="">Pilih template</option>
                            @foreach ($templates as $template)
                                <option value="{{ $template->id }}" @selected((string) old('template_id') === (string) $template->id)>
                                    [{{ \App\Modules\WhatsAppNotification\Enums\WhatsAppTemplateCategory::labelFor($template->category) }}] {{ $template->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 2.5rem;">
                                    <input type="checkbox" class="form-check-input" id="checkAllRecipients" aria-label="Pilih semua">
                                </th>
                                <th>Asesi</th>
                                <th>Nomor Pendaftaran</th>
                                <th>Skema</th>
                                <th>TUK</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($registrations as $registration)
                                <tr>
                                    <td>
                                        <input type="checkbox" class="form-check-input recipient-checkbox" name="registration_ids[]" value="{{ $registration->id }}" @checked(in_array($registration->id, old('registration_ids', []), true))>
                                    </td>
                                    <td class="small">
                                        <div class="fw-semibold">{{ $registration->applicant?->name ?? '-' }}</div>
                                        <div class="text-muted font-monospace">{{ $registration->applicant?->whatsapp ?: ($registration->applicant?->phone ?: 'Nomor belum diisi') }}</div>
                                    </td>
                                    <td class="small font-monospace">{{ $registration->displayNumber() }}</td>
                                    <td class="small">{{ $registration->scheme?->name ?? '-' }}</td>
                                    <td class="small">{{ $registration->tuk?->name ?? '-' }}</td>
                                    <td><x-registration-status :status="$registration->status" /></td>
                                    <td class="text-end">
                                        <a href="{{ route('whatsapp.send.preview', $registration) }}" class="btn btn-outline-primary btn-sm">Pratinjau</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted small py-4">Tidak ada pendaftaran yang dapat dihubungi sesuai filter dan kewenangan Anda.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer d-flex flex-wrap gap-2 justify-content-between align-items-center">
                    <div class="d-flex flex-wrap gap-3 align-items-center">
                        <div class="form-check small mb-0">
                            <input type="checkbox" class="form-check-input" id="save_draft" name="save_draft" value="1" @checked(old('save_draft'))>
                            <label class="form-check-label" for="save_draft">Simpan sebagai draft (belum siap dibuka)</label>
                        </div>
                        <span class="small text-muted">{{ $registrations->total() }} pendaftaran</span>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm" @disabled($registrations->isEmpty())>
                        <i class="bi bi-send me-1"></i> Siapkan Notifikasi untuk Pilihan
                    </button>
                </div>
            </div>
        </form>

        @if ($registrations->hasPages())
            <div class="mt-3">{{ $registrations->links() }}</div>
        @endif
    @endif
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const all = document.getElementById('checkAllRecipients');
            if (!all) return;
            all.addEventListener('change', () => {
                document.querySelectorAll('.recipient-checkbox').forEach((box) => {
                    box.checked = all.checked;
                });
            });
        });
    </script>
@endpush
