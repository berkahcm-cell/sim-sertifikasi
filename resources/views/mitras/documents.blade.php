@extends('layouts.app')

@section('title', 'Dokumen Mitra')

@section('page-header')
    <x-page-header title="Dokumen Mitra" :subtitle="'Dokumen privat untuk '.$mitra->name.'.'">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Manajemen Mitra', 'url' => route('mitras.index')],
                ['label' => $mitra->name, 'url' => route('mitras.show', $mitra)],
                ['label' => 'Dokumen'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('mitras.show', $mitra) }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Detail
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @php
        $canManage = auth()->user()->can('manageDocuments', $mitra);
        $statusOf = fn ($document) => \App\Enums\DocumentStatus::tryFrom((string) ($document->metadata['verification_status'] ?? 'pending'))
            ?? \App\Enums\DocumentStatus::Pending;
    @endphp

    <div class="alert alert-info small">
        <i class="bi bi-shield-lock me-1"></i>
        Dokumen disimpan pada penyimpanan privat (<code>storage/app/private</code>). Akses unduhan hanya melalui route
        terotorisasi dan tidak memakai URL storage publik.
    </div>

    @if ($canManage)
        <div class="card sim-card mb-3">
            <div class="card-header">Unggah Dokumen</div>
            <div class="card-body">
                <form method="POST" action="{{ route('mitras.documents.store', $mitra) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="row g-3 align-items-end">
                        <div class="col-12 col-md-4">
                            <label for="type" class="form-label fw-semibold">Jenis Dokumen <span class="text-danger">*</span></label>
                            <select class="form-select @error('type') is-invalid @enderror" id="type" name="type" required>
                                <option value="">Pilih jenis dokumen</option>
                                @foreach ($types as $value => $label)
                                    <option value="{{ $value }}" @selected(old('type') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12 col-md-5">
                            <label for="document" class="form-label fw-semibold">File <span class="text-danger">*</span></label>
                            <input type="file" class="form-control @error('document') is-invalid @enderror" id="document" name="document" required>
                            @error('document')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">
                                Maksimal {{ number_format($maxKb / 1024, 1) }} MB. Format: {{ strtoupper(str_replace(',', ', ', $allowedMimes)) }}.
                            </div>
                        </div>
                        <div class="col-12 col-md-3">
                            <label for="notes" class="form-label fw-semibold">Catatan</label>
                            <input type="text" class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes"
                                   value="{{ old('notes') }}" maxlength="1000">
                            @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-upload me-1"></i> Unggah ke Penyimpanan Privat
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
                        <th scope="col">Verifikasi</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($documents as $document)
                        @php $status = $statusOf($document); @endphp
                        <tr>
                            <td class="small">{{ \App\Enums\MitraDocumentType::labelFor($document->category) }}</td>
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
                            <td class="small">
                                <span class="badge rounded-pill text-bg-{{ $status->badgeClass() }}">{{ $status->label() }}</span>
                                @if (! empty($document->metadata['verification_notes']))
                                    <div class="text-muted mt-1">{{ $document->metadata['verification_notes'] }}</div>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-flex flex-wrap justify-content-end gap-1">
                                    <a href="{{ route('mitras.documents.download', [$mitra, $document->id]) }}"
                                       class="btn btn-sm btn-outline-secondary" title="Unduh dokumen">
                                        <i class="bi bi-download"></i>
                                    </a>

                                    @if ($canManage)
                                        <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse"
                                                data-bs-target="#verify-{{ $document->id }}" aria-expanded="false"
                                                aria-controls="verify-{{ $document->id }}" title="Verifikasi">
                                            <i class="bi bi-patch-check"></i>
                                        </button>

                                        <form method="POST" action="{{ route('mitras.documents.destroy', [$mitra, $document->id]) }}"
                                              onsubmit="return confirm('Hapus dokumen ini? Tindakan ini dicatat pada audit log.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>

                                @if ($canManage)
                                    <div class="collapse mt-2 text-start" id="verify-{{ $document->id }}">
                                        <form method="POST" action="{{ route('mitras.documents.verify', [$mitra, $document->id]) }}"
                                              class="border rounded p-2">
                                            @csrf
                                            @method('PATCH')
                                            <label for="verification_status_{{ $document->id }}" class="form-label small fw-semibold">Status Verifikasi</label>
                                            <select class="form-select form-select-sm mb-2" id="verification_status_{{ $document->id }}"
                                                    name="verification_status" required>
                                                @foreach ($verificationStatuses as $verificationStatus)
                                                    <option value="{{ $verificationStatus->value }}"
                                                            @selected($status === $verificationStatus)>{{ $verificationStatus->label() }}</option>
                                                @endforeach
                                            </select>
                                            <label for="verification_notes_{{ $document->id }}" class="form-label small fw-semibold">Catatan Verifikasi</label>
                                            <textarea class="form-control form-control-sm mb-2" id="verification_notes_{{ $document->id }}"
                                                      name="verification_notes" rows="2" maxlength="1000">{{ $document->metadata['verification_notes'] ?? '' }}</textarea>
                                            <button type="submit" class="btn btn-sm btn-primary w-100">
                                                <i class="bi bi-save me-1"></i> Simpan
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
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
