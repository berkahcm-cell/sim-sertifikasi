@extends('layouts.app')

@section('title', 'Kewenangan Skema Asesor')

@section('page-header')
    <x-page-header title="Kewenangan Skema Asesor" :subtitle="'Skema sertifikasi yang menjadi kewenangan '.$assessor->displayName().'.'">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Manajemen Asesor', 'url' => route('assessors.index')],
                ['label' => $assessor->name, 'url' => route('assessors.show', $assessor)],
                ['label' => 'Kewenangan Skema'],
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
    <div class="alert alert-info small">
        <i class="bi bi-info-circle me-1"></i>
        Kewenangan skema yang dinonaktifkan tidak dihapus agar riwayat penugasan pada sprint berikutnya tetap dapat ditelusuri.
    </div>

    @if ($canManage)
        <div class="card sim-card mb-3">
            <div class="card-header">Berikan Kewenangan Skema</div>
            <div class="card-body">
                <form method="POST" action="{{ route('assessors.schemes.store', $assessor) }}">
                    @csrf
                    <div class="row g-3 align-items-end">
                        <div class="col-12 col-md-4">
                            <label for="scheme_id" class="form-label fw-semibold">Skema Sertifikasi <span class="text-danger">*</span></label>
                            <select class="form-select @error('scheme_id') is-invalid @enderror" id="scheme_id" name="scheme_id" required>
                                <option value="">Pilih skema</option>
                                @foreach ($schemeOptions as $scheme)
                                    <option value="{{ $scheme->id }}" @selected((string) old('scheme_id') === (string) $scheme->id)>
                                        {{ $scheme->code }} - {{ $scheme->name }}{{ $scheme->is_active ? '' : ' (nonaktif)' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('scheme_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-6 col-md-2">
                            <label for="assigned_at" class="form-label fw-semibold">Diberikan</label>
                            <input type="date" class="form-control @error('assigned_at') is-invalid @enderror" id="assigned_at"
                                   name="assigned_at" value="{{ old('assigned_at', now()->format('Y-m-d')) }}">
                            @error('assigned_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-6 col-md-2">
                            <label for="expires_at" class="form-label fw-semibold">Berakhir</label>
                            <input type="date" class="form-control @error('expires_at') is-invalid @enderror" id="expires_at"
                                   name="expires_at" value="{{ old('expires_at') }}">
                            @error('expires_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label fw-semibold d-block">Status</label>
                            <input type="hidden" name="is_active" value="0">
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active"
                                       value="1" @checked(old('is_active', true))>
                                <label class="form-check-label small" for="is_active">Aktif</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-plus-circle me-1"></i> Simpan Kewenangan
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Daftar Kewenangan Skema</span>
            <span class="badge text-bg-light fw-normal">{{ $authorizations->count() }} kewenangan</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sim-table">
                <thead>
                    <tr>
                        <th scope="col">Kode</th>
                        <th scope="col">Skema</th>
                        <th scope="col">Diberikan</th>
                        <th scope="col">Berakhir</th>
                        <th scope="col">Status</th>
                        @if ($canManage)<th scope="col" class="text-end">Aksi</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($authorizations as $authorization)
                        <tr>
                            <td class="small font-monospace">{{ $authorization->scheme?->code ?? '-' }}</td>
                            <td class="small">
                                <div class="fw-semibold">{{ $authorization->scheme?->name ?? 'Skema tidak ditemukan' }}</div>
                                <div class="text-muted">{{ $authorization->scheme?->type ?? '' }}</div>
                            </td>
                            <td class="small text-nowrap">{{ $authorization->assigned_at?->format('d-m-Y') ?? '-' }}</td>
                            <td class="small text-nowrap">{{ $authorization->expires_at?->format('d-m-Y') ?? '-' }}</td>
                            <td>
                                <span class="badge text-bg-{{ $authorization->is_active ? 'success' : 'secondary' }}">
                                    {{ $authorization->is_active ? 'Aktif' : 'Tidak Aktif' }}
                                </span>
                            </td>
                            @if ($canManage)
                                <td class="text-end">
                                    <div class="d-flex flex-wrap justify-content-end gap-1">
                                        <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse"
                                                data-bs-target="#edit-{{ $authorization->id }}" aria-expanded="false"
                                                aria-controls="edit-{{ $authorization->id }}" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        @if ($authorization->is_active)
                                            <form method="POST" action="{{ route('assessors.schemes.destroy', [$assessor, $authorization->id]) }}"
                                                  onsubmit="return confirm('Nonaktifkan kewenangan skema ini? Riwayat tetap tersimpan.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Nonaktifkan">
                                                    <i class="bi bi-slash-circle"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            @endif
                        </tr>
                        @if ($canManage)
                            <tr class="collapse" id="edit-{{ $authorization->id }}">
                                <td colspan="6" class="bg-light">
                                    <form method="POST" action="{{ route('assessors.schemes.update', [$assessor, $authorization->id]) }}">
                                        @csrf
                                        @method('PUT')
                                        <div class="row g-2 align-items-end p-2">
                                            <div class="col-12 col-md-4">
                                                <label class="form-label small fw-semibold">Skema</label>
                                                <select class="form-select form-select-sm" name="scheme_id" required>
                                                    @foreach ($schemeOptions as $scheme)
                                                        <option value="{{ $scheme->id }}" @selected($authorization->scheme_id === $scheme->id)>
                                                            {{ $scheme->code }} - {{ $scheme->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-6 col-md-2">
                                                <label class="form-label small fw-semibold">Diberikan</label>
                                                <input type="date" class="form-control form-control-sm" name="assigned_at"
                                                       value="{{ $authorization->assigned_at?->format('Y-m-d') }}">
                                            </div>
                                            <div class="col-6 col-md-2">
                                                <label class="form-label small fw-semibold">Berakhir</label>
                                                <input type="date" class="form-control form-control-sm" name="expires_at"
                                                       value="{{ $authorization->expires_at?->format('Y-m-d') }}">
                                            </div>
                                            <div class="col-6 col-md-2">
                                                <label class="form-label small fw-semibold">Status</label>
                                                <input type="hidden" name="is_active" value="0">
                                                <div class="form-check form-switch mt-1">
                                                    <input class="form-check-input" type="checkbox" name="is_active" value="1"
                                                           @checked($authorization->is_active)>
                                                    <label class="form-check-label small">Aktif</label>
                                                </div>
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
                            <td colspan="{{ $canManage ? 6 : 5 }}" class="text-center text-muted py-5">
                                <i class="bi bi-journal-check fs-2 d-block mb-2"></i>
                                Kewenangan skema belum dicatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
