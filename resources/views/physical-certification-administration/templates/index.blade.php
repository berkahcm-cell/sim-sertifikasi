@extends('layouts.app')

@section('title', 'Template Dokumen')

@section('page-header')
    <x-page-header title="Template Dokumen" subtitle="Kelola template internal LSP KOMSINDO dan template resmi berreferensi sumber. Template resmi BNSP terkunci, wajib referensi sumber, dan tidak boleh diubah atau diklaim terverifikasi tanpa dasar resmi.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.physical-admin.dashboard')],
                ['label' => 'Template Dokumen'],
            ]" />
        </x-slot:breadcrumb>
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
        <i class="bi bi-info-circle me-1"></i>
        Template resmi (kind <code>official_bnsp</code>) wajib mencantumkan referensi sumber resmi dan otomatis terkunci. Aplikasi tidak mengarang nomor formulir atau format resmi BNSP.
    </div>

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.physical-admin.templates.index') }}" class="row g-2 align-items-end">
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-semibold" for="tpl-category">Kategori</label>
                    <select id="tpl-category" name="category" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($categories as $value => $label)
                            <option value="{{ $value }}" @selected(request('category') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-semibold" for="tpl-kind">Jenis</label>
                    <select id="tpl-kind" name="kind" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($kinds as $value => $label)
                            <option value="{{ $value }}" @selected(request('kind') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                    <a href="{{ route('admin.physical-admin.templates.index') }}" class="btn btn-outline-secondary" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-file-earmark-ruled me-1"></i> Daftar Template</span>
            <span class="badge text-bg-light border">Total {{ $templates->total() }}</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Kode / Nama</th><th>Kategori</th><th>Jenis Dokumen</th><th>Versi / Berlaku</th><th>Jenis</th><th>Aktif</th><th>Sumber / Peninjau</th><th>Berkas</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse ($templates as $template)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $template->name }}</div>
                                <div class="small text-muted">{{ $template->code }}</div>
                            </td>
                            <td class="small">{{ $categories[$template->category] ?? $template->category }}</td>
                            <td class="small">{{ $documentTypes[$template->document_type] ?? ($template->document_type ?: 'Umum') }}</td>
                            <td class="small">{{ $template->version }}<br>{{ $template->effective_date?->format('d-m-Y') ?? '-' }}</td>
                            <td>
                                <span class="badge text-bg-{{ $template->isOfficial() ? 'danger' : 'secondary' }}">{{ $template->isOfficial() ? 'Resmi BNSP' : 'Internal LSP' }}</span>
                                @if ($template->is_locked)<div class="small text-muted">Terkunci</div>@endif
                            </td>
                            <td>{!! $template->is_active ? '<span class="badge text-bg-success">Aktif</span>' : '<span class="badge text-bg-secondary">Nonaktif</span>' !!}</td>
                            <td class="small">
                                <div>{{ $template->source_reference ?: 'Tanpa referensi sumber' }}</div>
                                <div class="text-muted">Dibuat: {{ $template->creator?->name ?? '-' }}</div>
                                <div class="text-muted">Ditinjau: {{ $template->reviewer?->name ?? '-' }} {{ $template->approved_at?->format('d-m-Y') }}</div>
                                @if (! empty($template->change_history))
                                    <details class="mt-1">
                                        <summary class="small">Riwayat ({{ count($template->change_history) }})</summary>
                                        <ul class="small mb-0 ps-3">
                                            @foreach ($template->change_history as $history)
                                                <li>v{{ $history['version'] ?? '-' }}: {{ $history['note'] ?? '-' }} ({{ $history['by'] ?? '-' }}, {{ $history['at'] ?? '-' }})</li>
                                            @endforeach
                                        </ul>
                                    </details>
                                @endif
                            </td>
                            <td class="small">
                                @if ($template->file_path)
                                    <a href="{{ route('admin.physical-admin.templates.download', $template->id) }}" class="btn btn-outline-secondary btn-sm">Unduh</a>
                                    <div class="text-muted">{{ $template->original_name }}</div>
                                @else
                                    <span class="text-muted">Belum ada berkas</span>
                                @endif
                            </td>
                            <td>
                                @if (! $template->isOfficial() && ! $template->is_locked)
                                    <button class="btn btn-outline-primary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#tpl-edit-{{ $template->id }}">Ubah</button>
                                    <form method="POST" action="{{ route('admin.physical-admin.templates.review', $template->id) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-success btn-sm">Tinjau</button>
                                    </form>
                                    <div class="collapse mt-2" id="tpl-edit-{{ $template->id }}">
                                        <form method="POST" action="{{ route('admin.physical-admin.templates.update', $template->id) }}" enctype="multipart/form-data" class="border rounded p-2" style="min-width:260px;">
                                            @csrf
                                            <div class="mb-1"><label class="form-label small">Nama</label><input type="text" name="name" value="{{ $template->name }}" class="form-control form-control-sm" required maxlength="180"></div>
                                            <div class="mb-1"><label class="form-label small">Kode</label><input type="text" name="code" value="{{ $template->code }}" class="form-control form-control-sm" required maxlength="80"></div>
                                            <div class="mb-1"><label class="form-label small">Kategori</label><select name="category" class="form-select form-select-sm">@foreach ($categories as $value => $label)<option value="{{ $value }}" @selected($template->category === $value)>{{ $label }}</option>@endforeach</select></div>
                                            <div class="mb-1"><label class="form-label small">Jenis Dokumen</label><select name="document_type" class="form-select form-select-sm"><option value="">Umum</option>@foreach ($documentTypes as $value => $label)<option value="{{ $value }}" @selected($template->document_type === $value)>{{ $label }}</option>@endforeach</select></div>
                                            <div class="mb-1"><label class="form-label small">Versi</label><input type="text" name="version" value="{{ $template->version }}" class="form-control form-control-sm" required maxlength="30"></div>
                                            <div class="mb-1"><label class="form-label small">Tanggal Berlaku</label><input type="date" name="effective_date" value="{{ $template->effective_date?->toDateString() }}" class="form-control form-control-sm"></div>
                                            <div class="mb-1"><label class="form-label small">Jenis</label><select name="kind" class="form-select form-select-sm">@foreach ($kinds as $value => $label)<option value="{{ $value }}" @selected($template->kind === $value)>{{ $label }}</option>@endforeach</select></div>
                                            <div class="mb-1"><label class="form-label small">Referensi Sumber</label><textarea name="source_reference" class="form-control form-control-sm" rows="2" maxlength="2000">{{ $template->source_reference }}</textarea></div>
                                            <div class="mb-1"><label class="form-label small">Catatan Perubahan</label><input type="text" name="change_note" class="form-control form-control-sm" maxlength="500"></div>
                                            <div class="mb-1"><label class="form-label small">Ganti Berkas (opsional)</label><input type="file" name="file" class="form-control form-control-sm" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"></div>
                                            <div class="form-check mb-2"><input type="hidden" name="is_active" value="0"><input type="checkbox" class="form-check-input" name="is_active" value="1" @checked($template->is_active)><label class="form-check-label small">Aktif</label></div>
                                            <button type="submit" class="btn btn-primary btn-sm w-100">Simpan Perubahan</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-muted small">Terkunci (template resmi)</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">Belum ada template.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($templates->hasPages())
            <div class="card-footer bg-white">{{ $templates->links() }}</div>
        @endif
    </div>

    @if (auth()->user()?->can('physical-admin.templates.manage'))
        <div class="card sim-card">
            <div class="card-header fw-semibold"><i class="bi bi-plus-circle me-1"></i> Tambah Template</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.physical-admin.templates.store') }}" enctype="multipart/form-data" class="row g-2">
                    @csrf
                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-semibold" for="new-name">Nama Template</label>
                        <input id="new-name" type="text" name="name" class="form-control form-control-sm" required maxlength="180" value="{{ old('name') }}">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-semibold" for="new-code">Kode</label>
                        <input id="new-code" type="text" name="code" class="form-control form-control-sm" required maxlength="80" value="{{ old('code') }}">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-semibold" for="new-category">Kategori</label>
                        <select id="new-category" name="category" class="form-select form-select-sm" required>
                            @foreach ($categories as $value => $label)
                                <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-semibold" for="new-doctype">Jenis Dokumen</label>
                        <select id="new-doctype" name="document_type" class="form-select form-select-sm">
                            <option value="">Umum</option>
                            @foreach ($documentTypes as $value => $label)
                                <option value="{{ $value }}" @selected(old('document_type') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-semibold" for="new-version">Versi</label>
                        <input id="new-version" type="text" name="version" class="form-control form-control-sm" required maxlength="30" value="{{ old('version', '1.0') }}">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-semibold" for="new-effective">Tanggal Berlaku</label>
                        <input id="new-effective" type="date" name="effective_date" class="form-control form-control-sm" value="{{ old('effective_date') }}">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-semibold" for="new-kind">Jenis</label>
                        <select id="new-kind" name="kind" class="form-select form-select-sm" required>
                            @foreach ($kinds as $value => $label)
                                <option value="{{ $value }}" @selected(old('kind', 'internal_lsp') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-semibold" for="new-file">Berkas (opsional)</label>
                        <input id="new-file" type="file" name="file" class="form-control form-control-sm" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-semibold" for="new-source">Referensi Sumber (wajib untuk template resmi BNSP)</label>
                        <input id="new-source" type="text" name="source_reference" class="form-control form-control-sm" maxlength="2000" value="{{ old('source_reference') }}">
                    </div>
                    <div class="col-12">
                        <div class="form-check mb-2">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" class="form-check-input" id="new-active" name="is_active" value="1" @checked(old('is_active', '1') === '1')>
                            <label class="form-check-label small" for="new-active">Aktif</label>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i> Simpan Template</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection
