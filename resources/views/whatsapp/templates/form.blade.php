@extends('layouts.app')

@section('title', $template ? 'Ubah Template Pesan' : 'Tambah Template Pesan')

@section('page-header')
    <x-page-header :title="$template ? 'Ubah Template Pesan WhatsApp' : 'Tambah Template Pesan WhatsApp'" subtitle="Gunakan placeholder yang dikenal agar pesan dapat diisi dari data aktual pendaftaran.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Template Pesan', 'url' => route('whatsapp.templates.index')],
                ['label' => $template ? 'Ubah' : 'Tambah'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('whatsapp.templates.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('whatsapp._nav')

    @php
        $selectedPlaceholders = old('allowed_placeholders', $template?->placeholderKeys() ?? []);
        $isActive = session()->hasOldInput() ? (bool) old('is_active') : ($template?->is_active ?? true);
    @endphp

    <div class="card sim-card">
        <div class="card-header fw-semibold">{{ $template ? 'Form Ubah Template' : 'Form Template Baru' }}</div>
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger small">
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ $template ? route('whatsapp.templates.update', $template) : route('whatsapp.templates.store') }}">
                @csrf
                @if ($template)
                    @method('PUT')
                @endif

                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="tpl_name" class="form-label fw-semibold">Nama Template</label>
                        <input type="text" id="tpl_name" name="name" value="{{ old('name', $template?->name) }}" maxlength="150" required class="form-control @error('name') is-invalid @enderror">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label for="tpl_category" class="form-label fw-semibold">Kategori</label>
                        <select id="tpl_category" name="category" required class="form-select @error('category') is-invalid @enderror">
                            <option value="">Pilih kategori</option>
                            @foreach ($categoryOptions as $value => $label)
                                <option value="{{ $value }}" @selected(old('category', $template?->category) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="mt-3">
                    <label for="tpl_subject" class="form-label fw-semibold">Subjek / Judul Pesan (opsional)</label>
                    <input type="text" id="tpl_subject" name="subject" value="{{ old('subject', $template?->subject) }}" maxlength="180" class="form-control @error('subject') is-invalid @enderror">
                    @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mt-3">
                    <label for="tpl_body" class="form-label fw-semibold">Isi Pesan</label>
                    <textarea id="tpl_body" name="body" rows="12" maxlength="{{ (int) config('sim_serti.whatsapp.template_max_length', 10000) }}" required class="form-control font-monospace @error('body') is-invalid @enderror">{{ old('body', $template?->body) }}</textarea>
                    @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">Gunakan newline untuk paragraf. Placeholder yang tidak dikenal akan ditolak.</div>
                </div>

                <div class="mt-3">
                    <div class="fw-semibold mb-2">Variabel yang Diizinkan</div>
                    <div class="row g-2">
                        @foreach ($placeholderOptions as $key => $label)
                            <div class="col-md-4">
                                <div class="form-check small">
                                    <input type="checkbox" class="form-check-input" id="ph_{{ $key }}" name="allowed_placeholders[]" value="{{ $key }}" @checked(in_array($key, old('allowed_placeholders', $selectedPlaceholders), true))>
                                    <label class="form-check-label" for="ph_{{ $key }}">
                                        {{ $label }} <span class="font-monospace text-muted">{{ '{'.$key.'}' }}</span>
                                    </label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="form-text">Jika tidak ada yang dicentang, sistem otomatis mendeteksi placeholder yang dikenal dari isi pesan.</div>
                </div>

                <div class="form-check mt-3">
                    <input type="checkbox" class="form-check-input" id="tpl_active" name="is_active" value="1" @checked($isActive)>
                    <label class="form-check-label" for="tpl_active">Template aktif dan dapat dipilih saat mengirim notifikasi</label>
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Template</button>
                    <a href="{{ route('whatsapp.templates.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
