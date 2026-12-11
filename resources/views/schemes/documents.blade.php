@extends('layouts.app')

@section('title', 'Dokumen Skema Sertifikasi')

@section('page-header')
    <x-page-header title="Dokumen Skema Sertifikasi" :subtitle="'Dokumen privat untuk '.$scheme->name.'.'">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Skema Sertifikasi', 'url' => route('schemes.index')],
                ['label' => $scheme->name, 'url' => route('schemes.show', $scheme)],
                ['label' => 'Dokumen'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('schemes.show', $scheme) }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Detail
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="alert alert-info small">
        <i class="bi bi-shield-lock me-1"></i>
        Dokumen disimpan pada penyimpanan privat (<code>storage/app/private</code>). Akses unduhan hanya melalui route
        terotorisasi dan tidak memakai URL storage publik.
    </div>

    @if ($canManage)
        <div class="card sim-card mb-3">
            <div class="card-header">Unggah / Ganti Dokumen</div>
            <div class="card-body">
                <form method="POST" action="{{ route('schemes.documents.store', $scheme) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="row g-3 align-items-end">
                        <div class="col-12 col-md-3">
                            <label for="type" class="form-label fw-semibold">Jenis Dokumen <span class="text-danger">*</span></label>
                            <select class="form-select @error('type') is-invalid @enderror" id="type" name="type" required>
                                <option value="">Pilih jenis dokumen</option>
                                @foreach ($types as $value => $label)
                                    <option value="{{ $value }}" @selected(old('type') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="document" class="form-label fw-semibold">File <span class="text-danger">*</span></label>
                            <input type="file" class="form-control @error('document') is-invalid @enderror" id="document" name="document" required>
                            @error('document')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">
                                Maksimal {{ number_format($maxKb / 1024, 1) }} MB. Format: {{ strtoupper(str_replace(',', ', ', $allowedMimes)) }}.
                            </div>
                        </div>
                        <div class="col-12 col-md-3">
                            <label for="replace_document_id" class="form-label fw-semibold">Ganti Dokumen (opsional)</label>
                            <select class="form-select @error('replace_document_id') is-invalid @enderror" id="replace_document_id" name="replace_document_id">
                                <option value="">Tidak mengganti</option>
                                @foreach ($documents as $document)
                                    <option value="{{ $document->id }}" @selected((string) old('replace_document_id') === (string) $document->id)>
                                        {{ \App\Enums\SchemeDocumentType::labelFor($document->category) }} - {{ $document->original_name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('replace_document_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12 col-md-2">
                            <label for="notes" class="form-label fw-semibold">Catatan</label>
                            <input type="text" class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes"
                                   value="{{ old('notes') }}" maxlength="1000">
                            @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-upload me-1"></i> Simpan ke Penyimpanan Privat
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Daftar Dokumen</span>
            <span class="badge text-bg-light fw-normal">{{ $documents->count() }} dokumen</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sim-table">
                <thead>
                    <tr>
                        <th scope="col">Jenis</th>
                        <th scope="col">Nama File</th>
                        <th scope="col">Ukuran</th>
                        <th scope="col">Diunggah Oleh</th>
                        <th scope="col">Tanggal</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($documents as $document)
                        <tr>
                            <td class="small">{{ \App\Enums\SchemeDocumentType::labelFor($document->category) }}</td>
                            <td class="small">
                                <div class="fw-semibold">{{ $document->original_name }}</div>
                                <div class="text-muted font-monospace">{{ $document->mime_type }}</div>
                                @if (! empty($document->metadata['notes']))
                                    <div class="text-muted">Catatan: {{ $document->metadata['notes'] }}</div>
                                @endif
                            </td>
                            <td class="small text-nowrap">{{ number_format($document->size / 1024, 1) }} KB</td>
                            <td class="small">{{ $document->uploader?->name ?? 'Tidak diketahui' }}</td>
                            <td class="small text-nowrap">{{ $document->created_at?->format('d-m-Y H:i') }}</td>
                            <td class="text-end">
                                <div class="d-flex flex-wrap justify-content-end gap-1">
                                    <a href="{{ route('schemes.documents.download', [$scheme, $document->id]) }}"
                                       class="btn btn-sm btn-outline-secondary" title="Unduh dokumen">
                                        <i class="bi bi-download"></i>
                                    </a>

                                    @if ($canManage)
                                        <form method="POST" action="{{ route('schemes.documents.destroy', [$scheme, $document->id]) }}"
                                              onsubmit="return confirm('Hapus dokumen ini? Tindakan ini dicatat pada audit log.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                <i class="bi bi-folder2-open fs-2 d-block mb-2"></i>
                                Data dokumen belum tersedia.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
