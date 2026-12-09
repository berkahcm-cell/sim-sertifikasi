@extends('layouts.app')

@section('title', 'Fasilitas TUK')

@section('page-header')
    <x-page-header title="Fasilitas TUK" :subtitle="'Sarana dan prasarana untuk '.$tuk->name.'.'">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Manajemen TUK', 'url' => route('tuks.index')],
                ['label' => $tuk->name, 'url' => route('tuks.show', $tuk)],
                ['label' => 'Fasilitas'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('tuks.show', $tuk) }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Detail
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @if ($canManage)
        <div class="card sim-card mb-3">
            <div class="card-header">Tambah Fasilitas</div>
            <div class="card-body">
                <form method="POST" action="{{ route('tuks.facilities.store', $tuk) }}">
                    @csrf
                    <div class="row g-3 align-items-end">
                        <div class="col-12 col-md-4">
                            <label for="name" class="form-label fw-semibold">Nama Fasilitas <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
                                   value="{{ old('name') }}" required maxlength="150">
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12 col-md-3">
                            <label for="category" class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
                            <select class="form-select @error('category') is-invalid @enderror" id="category" name="category" required>
                                <option value="">Pilih kategori</option>
                                @foreach ($categories as $value => $label)
                                    <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-6 col-md-2">
                            <label for="quantity" class="form-label fw-semibold">Jumlah</label>
                            <input type="number" class="form-control @error('quantity') is-invalid @enderror" id="quantity" name="quantity"
                                   value="{{ old('quantity') }}" min="0" max="100000">
                            @error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-6 col-md-3">
                            <label for="condition" class="form-label fw-semibold">Kondisi <span class="text-danger">*</span></label>
                            <select class="form-select @error('condition') is-invalid @enderror" id="condition" name="condition" required>
                                @foreach ($conditions as $value => $label)
                                    <option value="{{ $value }}" @selected(old('condition') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('condition')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="description" class="form-label fw-semibold">Deskripsi</label>
                            <input type="text" class="form-control @error('description') is-invalid @enderror" id="description" name="description"
                                   value="{{ old('description') }}" maxlength="1000">
                            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="notes" class="form-label fw-semibold">Catatan</label>
                            <input type="text" class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes"
                                   value="{{ old('notes') }}" maxlength="1000">
                            @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-plus-circle me-1"></i> Tambah Fasilitas
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Daftar Fasilitas</span>
            <span class="badge text-bg-light fw-normal">{{ $facilities->count() }} fasilitas</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sim-table">
                <thead>
                    <tr>
                        <th scope="col">Nama</th>
                        <th scope="col">Kategori</th>
                        <th scope="col">Jumlah</th>
                        <th scope="col">Kondisi</th>
                        <th scope="col">Deskripsi / Catatan</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($facilities as $facility)
                        <tr>
                            <td class="small fw-semibold">{{ $facility->name }}</td>
                            <td class="small">{{ $categories[$facility->category] ?? $facility->category }}</td>
                            <td class="small">{{ $facility->quantity ?? '-' }}</td>
                            <td>
                                <span class="badge rounded-pill text-bg-{{ $facility->condition->badgeClass() }}">
                                    {{ $facility->condition->label() }}
                                </span>
                            </td>
                            <td class="small">
                                <div>{{ $facility->description ?: '-' }}</div>
                                @if ($facility->notes)
                                    <div class="text-muted">Catatan: {{ $facility->notes }}</div>
                                @endif
                            </td>
                            <td class="text-end">
                                @if ($canManage)
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-primary" type="button" data-bs-toggle="collapse"
                                                data-bs-target="#edit-{{ $facility->id }}" aria-expanded="false"
                                                aria-controls="edit-{{ $facility->id }}" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <form method="POST" action="{{ route('tuks.facilities.destroy', [$tuk, $facility->id]) }}"
                                              onsubmit="return confirm('Hapus fasilitas ini? Tindakan ini dicatat pada audit log.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger" title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                        </tr>
                        @if ($canManage)
                            <tr class="table-light">
                                <td colspan="6" class="p-0">
                                    <div class="collapse" id="edit-{{ $facility->id }}">
                                        <form method="POST" action="{{ route('tuks.facilities.update', [$tuk, $facility->id]) }}" class="p-3">
                                            @csrf
                                            @method('PUT')
                                            <div class="row g-2 align-items-end">
                                                <div class="col-md-4">
                                                    <label class="form-label small fw-semibold" for="name_{{ $facility->id }}">Nama</label>
                                                    <input type="text" class="form-control form-control-sm" id="name_{{ $facility->id }}"
                                                           name="name" value="{{ $facility->name }}" required maxlength="150">
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label small fw-semibold" for="category_{{ $facility->id }}">Kategori</label>
                                                    <select class="form-select form-select-sm" id="category_{{ $facility->id }}" name="category" required>
                                                        @foreach ($categories as $value => $label)
                                                            <option value="{{ $value }}" @selected($facility->category === $value)>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-2">
                                                    <label class="form-label small fw-semibold" for="quantity_{{ $facility->id }}">Jumlah</label>
                                                    <input type="number" class="form-control form-control-sm" id="quantity_{{ $facility->id }}"
                                                           name="quantity" value="{{ $facility->quantity }}" min="0" max="100000">
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label small fw-semibold" for="condition_{{ $facility->id }}">Kondisi</label>
                                                    <select class="form-select form-select-sm" id="condition_{{ $facility->id }}" name="condition" required>
                                                        @foreach ($conditions as $value => $label)
                                                            <option value="{{ $value }}" @selected($facility->condition->value === $value)>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold" for="description_{{ $facility->id }}">Deskripsi</label>
                                                    <input type="text" class="form-control form-control-sm" id="description_{{ $facility->id }}"
                                                           name="description" value="{{ $facility->description }}" maxlength="1000">
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label small fw-semibold" for="notes_{{ $facility->id }}">Catatan</label>
                                                    <input type="text" class="form-control form-control-sm" id="notes_{{ $facility->id }}"
                                                           name="notes" value="{{ $facility->notes }}" maxlength="1000">
                                                </div>
                                                <div class="col-md-2">
                                                    <button type="submit" class="btn btn-sm btn-primary w-100">
                                                        <i class="bi bi-save me-1"></i> Simpan
                                                    </button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                <i class="bi bi-tools fs-2 d-block mb-2"></i>
                                Data fasilitas belum tersedia.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
