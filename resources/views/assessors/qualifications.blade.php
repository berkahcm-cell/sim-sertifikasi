@extends('layouts.app')

@section('title', 'Kualifikasi Asesor')

@section('page-header')
    <x-page-header title="Kualifikasi dan Kompetensi Asesor" :subtitle="'Kualifikasi untuk '.$assessor->displayName().'.'">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Manajemen Asesor', 'url' => route('assessors.index')],
                ['label' => $assessor->name, 'url' => route('assessors.show', $assessor)],
                ['label' => 'Kualifikasi'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('assessors.show', $assessor) }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Detail
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @if ($canManage)
        <div class="card sim-card mb-3">
            <div class="card-header">Tambah Kualifikasi</div>
            <div class="card-body">
                <form method="POST" action="{{ route('assessors.qualifications.store', $assessor) }}">
                    @csrf
                    <div class="row g-3 align-items-end">
                        <div class="col-12 col-md-3">
                            <label for="type" class="form-label fw-semibold">Jenis <span class="text-danger">*</span></label>
                            <select class="form-select @error('type') is-invalid @enderror" id="type" name="type" required>
                                <option value="">Pilih jenis</option>
                                @foreach ($types as $value => $label)
                                    <option value="{{ $value }}" @selected(old('type') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="name" class="form-label fw-semibold">Nama Kualifikasi <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
                                   value="{{ old('name') }}" required maxlength="200">
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-6 col-md-2">
                            <label for="document_number" class="form-label fw-semibold">No. Dokumen</label>
                            <input type="text" class="form-control @error('document_number') is-invalid @enderror" id="document_number"
                                   name="document_number" value="{{ old('document_number') }}" maxlength="100">
                            @error('document_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-6 col-md-3">
                            <label for="issuer" class="form-label fw-semibold">Penerbit</label>
                            <input type="text" class="form-control @error('issuer') is-invalid @enderror" id="issuer" name="issuer"
                                   value="{{ old('issuer') }}" maxlength="150">
                            @error('issuer')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-6 col-md-3">
                            <label for="issued_at" class="form-label fw-semibold">Tanggal Terbit</label>
                            <input type="date" class="form-control @error('issued_at') is-invalid @enderror" id="issued_at"
                                   name="issued_at" value="{{ old('issued_at') }}">
                            @error('issued_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-6 col-md-3">
                            <label for="expires_at" class="form-label fw-semibold">Berlaku Sampai</label>
                            <input type="date" class="form-control @error('expires_at') is-invalid @enderror" id="expires_at"
                                   name="expires_at" value="{{ old('expires_at') }}">
                            @error('expires_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-6 col-md-2">
                            <label for="is_active" class="form-label fw-semibold">Status</label>
                            <input type="hidden" name="is_active" value="0">
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active"
                                       value="1" @checked(old('is_active', true))>
                                <label class="form-check-label small" for="is_active">Aktif</label>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="notes" class="form-label fw-semibold">Catatan</label>
                            <input type="text" class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes"
                                   value="{{ old('notes') }}" maxlength="1000">
                            @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-plus-circle me-1"></i> Tambah Kualifikasi
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Daftar Kualifikasi</span>
            <span class="badge text-bg-light fw-normal">{{ $qualifications->count() }} kualifikasi</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sim-table">
                <thead>
                    <tr>
                        <th scope="col">Jenis</th>
                        <th scope="col">Nama</th>
                        <th scope="col">No. Dokumen</th>
                        <th scope="col">Penerbit</th>
                        <th scope="col">Terbit</th>
                        <th scope="col">Berlaku s.d.</th>
                        <th scope="col">Status</th>
                        @if ($canManage)<th scope="col" class="text-end">Aksi</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($qualifications as $qualification)
                        <tr>
                            <td class="small">{{ $qualification->typeLabel() }}</td>
                            <td class="small">
                                <div class="fw-semibold">{{ $qualification->name }}</div>
                                @if ($qualification->notes)
                                    <div class="text-muted">{{ $qualification->notes }}</div>
                                @endif
                            </td>
                            <td class="small font-monospace">{{ $qualification->document_number ?: '-' }}</td>
                            <td class="small">{{ $qualification->issuer ?: '-' }}</td>
                            <td class="small text-nowrap">{{ $qualification->issued_at?->format('d-m-Y') ?? '-' }}</td>
                            <td class="small text-nowrap">
                                {{ $qualification->expires_at?->format('d-m-Y') ?? '-' }}
                                @if ($qualification->isExpired())
                                    <span class="badge text-bg-danger ms-1">Kedaluwarsa</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge text-bg-{{ $qualification->is_active ? 'success' : 'secondary' }}">
                                    {{ $qualification->is_active ? 'Aktif' : 'Tidak Aktif' }}
                                </span>
                            </td>
                            @if ($canManage)
                                <td class="text-end">
                                    <div class="d-flex flex-wrap justify-content-end gap-1">
                                        <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse"
                                                data-bs-target="#edit-{{ $qualification->id }}" aria-expanded="false"
                                                aria-controls="edit-{{ $qualification->id }}" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <form method="POST" action="{{ route('assessors.qualifications.destroy', [$assessor, $qualification->id]) }}"
                                              onsubmit="return confirm('Hapus kualifikasi ini? Tindakan ini dicatat pada audit log.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                        @if ($canManage)
                            <tr class="collapse" id="edit-{{ $qualification->id }}">
                                <td colspan="8" class="bg-light">
                                    <form method="POST" action="{{ route('assessors.qualifications.update', [$assessor, $qualification->id]) }}">
                                        @csrf
                                        @method('PUT')
                                        <div class="row g-2 align-items-end p-2">
                                            <div class="col-12 col-md-2">
                                                <label class="form-label small fw-semibold">Jenis</label>
                                                <select class="form-select form-select-sm" name="type" required>
                                                    @foreach ($types as $value => $label)
                                                        <option value="{{ $value }}" @selected($qualification->type === $value)>{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-12 col-md-3">
                                                <label class="form-label small fw-semibold">Nama</label>
                                                <input type="text" class="form-control form-control-sm" name="name"
                                                       value="{{ $qualification->name }}" required maxlength="200">
                                            </div>
                                            <div class="col-6 col-md-2">
                                                <label class="form-label small fw-semibold">No. Dokumen</label>
                                                <input type="text" class="form-control form-control-sm" name="document_number"
                                                       value="{{ $qualification->document_number }}" maxlength="100">
                                            </div>
                                            <div class="col-6 col-md-2">
                                                <label class="form-label small fw-semibold">Penerbit</label>
                                                <input type="text" class="form-control form-control-sm" name="issuer"
                                                       value="{{ $qualification->issuer }}" maxlength="150">
                                            </div>
                                            <div class="col-6 col-md-2">
                                                <label class="form-label small fw-semibold">Terbit</label>
                                                <input type="date" class="form-control form-control-sm" name="issued_at"
                                                       value="{{ $qualification->issued_at?->format('Y-m-d') }}">
                                            </div>
                                            <div class="col-6 col-md-2">
                                                <label class="form-label small fw-semibold">Berlaku s.d.</label>
                                                <input type="date" class="form-control form-control-sm" name="expires_at"
                                                       value="{{ $qualification->expires_at?->format('Y-m-d') }}">
                                            </div>
                                            <div class="col-6 col-md-1">
                                                <label class="form-label small fw-semibold">Aktif</label>
                                                <input type="hidden" name="is_active" value="0">
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" name="is_active" value="1"
                                                           @checked($qualification->is_active)>
                                                </div>
                                            </div>
                                            <div class="col-12 col-md-3">
                                                <label class="form-label small fw-semibold">Catatan</label>
                                                <input type="text" class="form-control form-control-sm" name="notes"
                                                       value="{{ $qualification->notes }}" maxlength="1000">
                                            </div>
                                            <div class="col-12">
                                                <button type="submit" class="btn btn-sm btn-primary">
                                                    <i class="bi bi-save me-1"></i> Simpan Perubahan
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="{{ $canManage ? 8 : 7 }}" class="text-center text-muted py-5">
                                <i class="bi bi-patch-check fs-2 d-block mb-2"></i>
                                Data kualifikasi belum tersedia.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
