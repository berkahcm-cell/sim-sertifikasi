@extends('layouts.app')

@section('title', 'Dokumentasi Kegiatan')

@section('page-header')
    <x-page-header title="Dokumentasi Kegiatan" subtitle="Unggah dan kelola dokumentasi kegiatan sertifikasi. Berkas disimpan pada penyimpanan privat dengan unduhan terlindungi.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.physical-admin.dashboard')],
                ['label' => 'Dokumentasi Kegiatan'],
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

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.physical-admin.documentation.index') }}" class="row g-2 align-items-end">
                @include('physical-certification-administration.partials.filters', ['filters' => $filters, 'options' => $options, 'showStatus' => false])
                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                    <a href="{{ route('admin.physical-admin.documentation.index') }}" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    @if (auth()->user()?->can('physical-admin.documentation.manage'))
        <div class="card sim-card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-upload me-1"></i> Unggah Dokumentasi</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.physical-admin.documentation.store') }}" enctype="multipart/form-data" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-semibold" for="doc-schedule">Kegiatan</label>
                        <select id="doc-schedule" name="assessment_schedule_id" class="form-select" required>
                            <option value="">Pilih kegiatan...</option>
                            @foreach ($activities as $activity)
                                <option value="{{ $activity->id }}">{{ $activity->schedule_number ?: '#'.$activity->id }} &middot; {{ $activity->title ?: $activity->scheme?->name }} &middot; {{ $activity->assessment_date?->format('d-m-Y') }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-semibold" for="doc-category">Kategori</label>
                        <input id="doc-category" type="text" name="category" class="form-control" value="{{ old('category', 'dokumentasi_kegiatan') }}" maxlength="60">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-semibold" for="doc-title">Judul (opsional)</label>
                        <input id="doc-title" type="text" name="title" class="form-control" value="{{ old('title') }}" maxlength="180">
                    </div>
                    <div class="col-12 col-md-2">
                        <label class="form-label small fw-semibold" for="doc-file">Berkas</label>
                        <input id="doc-file" type="file" name="file" class="form-control" required accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx">
                    </div>
                    <div class="col-12 col-md-2">
                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-upload me-1"></i> Unggah</button>
                    </div>
                </form>
                <div class="small text-muted mt-1">Maksimal 5 MB; format PDF, JPG, JPEG, PNG, WEBP, DOC, DOCX. Berkas disimpan privat dan tidak dapat diakses tanpa autentikasi/otorisasi.</div>
            </div>
        </div>
    @endif

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-images me-1"></i> Daftar Dokumentasi</span>
            <span class="badge text-bg-light border">Total {{ $attachments->total() }}</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light"><tr><th>Berkas</th><th>Kategori</th><th>Kegiatan</th><th>Ukuran / Jenis</th><th>Diunggah</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse ($attachments as $attachment)
                        @php $schedule = $scheduleMap->get($attachment->attachable_id); @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $attachment->metadata['title'] ?? $attachment->original_name }}</div>
                                <div class="small text-muted">{{ $attachment->original_name }}</div>
                            </td>
                            <td class="small">{{ $attachment->category }}</td>
                            <td class="small">{{ $schedule?->schedule_number ?? '#'.$attachment->attachable_id }}<div class="text-muted">{{ $schedule?->tuk_name_snapshot ?? '' }}</div></td>
                            <td class="small">{{ number_format((int) $attachment->size, 0, ',', '.') }} byte<div class="text-muted">{{ $attachment->mime_type }}</div></td>
                            <td class="small">{{ $attachment->uploader?->name ?? '-' }}<br>{{ $attachment->created_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') }}</td>
                            <td>
                                <a href="{{ route('admin.physical-admin.documentation.download', $attachment->id) }}" class="btn btn-outline-primary btn-sm">Unduh</a>
                                @if (auth()->user()?->can('physical-admin.documentation.manage'))
                                    <form method="POST" action="{{ route('admin.physical-admin.documentation.destroy', $attachment->id) }}" class="d-inline" onsubmit="return confirm('Hapus dokumentasi ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada dokumentasi pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($attachments->hasPages())
            <div class="card-footer bg-white">{{ $attachments->links() }}</div>
        @endif
    </div>
@endsection
