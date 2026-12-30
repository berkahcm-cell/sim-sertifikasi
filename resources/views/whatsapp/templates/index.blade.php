@extends('layouts.app')

@section('title', 'Template Pesan WhatsApp')

@section('page-header')
    <x-page-header title="Template Pesan WhatsApp" subtitle="Kelola template pesan Click-to-Chat dengan placeholder yang tervalidasi.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'WhatsApp', 'url' => route('whatsapp.dashboard')],
                ['label' => 'Template Pesan'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @if (auth()->user()?->can('whatsapp.template.manage'))
                <a href="{{ route('whatsapp.templates.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> Tambah Template</a>
            @endif
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('whatsapp._nav')

    <div class="alert alert-light border small">
        <i class="bi bi-braces me-1"></i>
        Placeholder yang diperbolehkan: {nama_asesi}, {nomor_pendaftaran}, {nama_skema}, {nama_mitra}, {nama_tuk}, {tanggal_uji}, {waktu_uji}, {lokasi_uji}, {nama_asesor}, {status_aplikasi}, {status_apl01}, {status_apl02}, {status_asesmen}, {status_keputusan}, {nomor_sertifikat}.
        Perubahan template dicatat pada audit log.
    </div>

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('whatsapp.templates.index') }}" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label for="tpl_search" class="form-label small fw-semibold mb-1">Cari Template</label>
                    <input type="text" id="tpl_search" name="search" value="{{ $filters['search'] ?? '' }}" maxlength="150" class="form-control form-control-sm" placeholder="Nama, subjek, atau isi pesan">
                </div>
                <div class="col-md-3">
                    <label for="tpl_category" class="form-label small fw-semibold mb-1">Kategori</label>
                    <select id="tpl_category" name="category" class="form-select form-select-sm">
                        <option value="">Semua Kategori</option>
                        @foreach ($categoryOptions as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['category'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="tpl_active" class="form-label small fw-semibold mb-1">Status</label>
                    <select id="tpl_active" name="is_active" class="form-select form-select-sm">
                        <option value="">Semua</option>
                        <option value="1" @selected(($filters['is_active'] ?? '') === '1')>Aktif</option>
                        <option value="0" @selected(($filters['is_active'] ?? '') === '0')>Nonaktif</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i> Filter</button>
                    <a href="{{ route('whatsapp.templates.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nama / Subjek</th>
                        <th>Kategori</th>
                        <th>Placeholder</th>
                        <th>Isi Pesan</th>
                        <th>Status</th>
                        <th>Dipakai</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($templates as $template)
                        <tr>
                            <td class="small">
                                <div class="fw-semibold">{{ $template->name }}</div>
                                <div class="text-muted">{{ $template->subject ?: '-' }}</div>
                            </td>
                            <td class="small">{{ \App\Modules\WhatsAppNotification\Enums\WhatsAppTemplateCategory::labelFor($template->category) }}</td>
                            <td class="small">
                                @forelse ($template->placeholderKeys() as $key)
                                    <span class="badge text-bg-light border font-monospace">{{ '{'.$key.'}' }}</span>
                                @empty
                                    <span class="text-muted">-</span>
                                @endforelse
                            </td>
                            <td class="small text-muted" style="max-width: 280px;">{{ \Illuminate\Support\Str::limit($template->body, 140) }}</td>
                            <td>
                                @if ($template->is_active)
                                    <span class="badge text-bg-success">Aktif</span>
                                @else
                                    <span class="badge text-bg-secondary">Nonaktif</span>
                                @endif
                            </td>
                            <td class="small">{{ $template->logs_count ?? 0 }}</td>
                            <td class="text-end text-nowrap">
                                @if (auth()->user()?->can('whatsapp.template.manage'))
                                    <a href="{{ route('whatsapp.templates.edit', $template) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil-square"></i></a>
                                    <form method="POST" action="{{ route('whatsapp.templates.destroy', $template) }}" class="d-inline" onsubmit="return confirm('Hapus template {{ addslashes($template->name) }}? Template yang pernah dipakai tetap tercatat pada snapshot riwayat.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted small py-4">Belum ada template sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($templates->hasPages())
            <div class="card-footer">{{ $templates->links() }}</div>
        @endif
    </div>
@endsection
