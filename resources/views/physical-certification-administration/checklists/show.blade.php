@extends('layouts.app')

@section('title', 'Checklist Kelengkapan Laporan')

@section('page-header')
    <x-page-header :title="$checklist->title" :subtitle="'Kegiatan '.($checklist->schedule?->schedule_number ?? '-').' · '.($checklist->schedule?->tuk?->name ?? '-').' · '.($checklist->scheme?->name ?? '-')">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.physical-admin.dashboard')],
                ['label' => 'Checklist Kelengkapan Laporan', 'url' => route('admin.physical-admin.checklists.index')],
                ['label' => 'Detail Checklist'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.physical-admin.checklists.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @if (session('status'))
        <div class="alert alert-success small">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger small"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <div class="alert alert-secondary small">
        Status checklist: <span class="badge text-bg-{{ $checklist->status === 'final' ? 'success' : 'secondary' }}">{{ ucfirst($checklist->status) }}</span> &middot;
        Tipe: {{ $checklist->checklist_type }} &middot;
        Tipe kegiatan: {{ $checklist->activity_type ?: '-' }}.
        Butir wajib ditentukan dari konfigurasi tipe kegiatan/skema dan tidak otomatis wajib untuk semua kegiatan.
    </div>

    <form method="POST" action="{{ route('admin.physical-admin.checklists.update', $checklist->id) }}">
        @csrf
        @method('PUT')
        <div class="card sim-card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-list-check me-1"></i> Butir Pemeriksaan</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th style="width:11%">Kategori</th><th>Butir</th><th style="width:8%">Wajib</th><th style="width:8%">Selesai</th><th style="width:22%">Catatan</th><th style="width:15%">Dokumen Terkait</th></tr></thead>
                    <tbody>
                        @forelse ($checklist->items as $item)
                            <tr>
                                <td class="small">{{ $categories[$item->category] ?? $item->category }}</td>
                                <td>
                                    @if ($canManage && $checklist->status !== 'final')
                                        <input type="text" name="items[{{ $item->id }}][label]" value="{{ $item->label }}" class="form-control form-control-sm" maxlength="220">
                                    @else
                                        {{ $item->label }}
                                    @endif
                                </td>
                                <td>
                                    @if ($canManage && $checklist->status !== 'final')
                                        <input type="hidden" name="items[{{ $item->id }}][is_required]" value="0">
                                        <input type="checkbox" class="form-check-input" name="items[{{ $item->id }}][is_required]" value="1" @checked($item->is_required)>
                                    @else
                                        {{ $item->is_required ? 'Ya' : 'Tidak' }}
                                    @endif
                                </td>
                                <td>
                                    @if ($canManage && $checklist->status !== 'final')
                                        <input type="hidden" name="items[{{ $item->id }}][is_completed]" value="0">
                                        <input type="checkbox" class="form-check-input" name="items[{{ $item->id }}][is_completed]" value="1" @checked($item->is_completed)>
                                    @else
                                        {{ $item->is_completed ? 'Ya' : 'Belum' }}
                                    @endif
                                </td>
                                <td>
                                    @if ($canManage && $checklist->status !== 'final')
                                        <input type="text" name="items[{{ $item->id }}][notes]" value="{{ $item->notes }}" class="form-control form-control-sm" maxlength="500">
                                    @else
                                        <span class="small">{{ $item->notes ?: '-' }}</span>
                                    @endif
                                </td>
                                <td class="small">{{ $item->document?->title ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted">Belum ada butir checklist.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($canManage && $checklist->status !== 'final')
                <div class="card-body border-top">
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-md-2">
                            <label class="form-label small fw-semibold" for="new-category">Kategori</label>
                            <select id="new-category" name="new_item[category]" class="form-select form-select-sm">
                                @foreach ($categories as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-5">
                            <label class="form-label small fw-semibold" for="new-label">Butir Tambahan</label>
                            <input id="new-label" type="text" name="new_item[label]" class="form-control form-control-sm" maxlength="220" placeholder="Opsional: tambah butir baru">
                        </div>
                        <div class="col-12 col-md-2">
                            <input type="hidden" name="new_item[is_required]" value="0">
                            <div class="form-check mt-3">
                                <input type="checkbox" class="form-check-input" id="new-required" name="new_item[is_required]" value="1">
                                <label class="form-check-label small" for="new-required">Wajib</label>
                            </div>
                        </div>
                        <div class="col-12 col-md-3">
                            <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-save me-1"></i> Simpan Perubahan</button>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </form>

    @if ($canManage && $checklist->status !== 'final')
        <form method="POST" action="{{ route('admin.physical-admin.checklists.finalize', $checklist->id) }}" onsubmit="return confirm('Finalisasi checklist? Semua butir wajib harus sudah selesai.')">
            @csrf
            <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-shield-check me-1"></i> Finalisasi Checklist</button>
        </form>
    @endif
@endsection
