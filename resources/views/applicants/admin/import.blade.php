@extends('layouts.app')

@section('title', 'Impor Data Asesi')

@section('page-header')
    <x-page-header title="Impor Data Asesi" subtitle="Unggah CSV, tinjau validasi dan duplikat, lalu konfirmasi impor.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Master Asesi', 'url' => route('applicants.index')],
                ['label' => 'Impor CSV'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('applicants.import.template') }}" class="btn btn-outline-secondary">
                <i class="bi bi-filetype-csv me-1"></i> Unduh Template
            </a>
            <a href="{{ route('applicants.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0 ps-4 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card sim-card h-100">
                <div class="card-header">Unggah Berkas CSV</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('applicants.import.preview') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3">
                            <label for="file" class="form-label fw-semibold">Berkas CSV <span class="text-danger">*</span></label>
                            <input type="file" class="form-control @error('file') is-invalid @enderror" id="file" name="file" accept=".csv,text/csv" required>
                            <div class="form-text">Maksimal {{ (int) config('sim_serti.applicant_import_max_kb', 5120) }} KB. Gunakan header sesuai template.</div>
                            @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search me-1"></i> Pratinjau Validasi
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card sim-card h-100">
                <div class="card-header">Header Wajib CSV</div>
                <div class="card-body">
                    <p class="small text-muted">Kolom yang dikenali (urutan bebas, nama header huruf kecil):</p>
                    <div class="d-flex flex-wrap gap-1">
                        @foreach ($headers as $header)
                            <span class="badge text-bg-light font-monospace">{{ $header }}</span>
                        @endforeach
                    </div>
                    <ul class="small text-muted mt-3 mb-0">
                        <li>NIK harus 16 digit unik; email harus unik.</li>
                        <li>Baris duplikat/error dilewati dan tidak menimpa data yang sudah ada.</li>
                        <li>Batch di atas {{ (int) config('sim_serti.applicant_import_queue_threshold', 100) }} baris diproses melalui antrean.</li>
                        <li>Berkas disimpan pada penyimpanan privat dan aksi operator tercatat di audit log.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="card sim-card mt-3">
        <div class="card-header">Riwayat Batch Impor</div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Berkas</th>
                        <th>Operator</th>
                        <th>Status</th>
                        <th>Total</th>
                        <th>Dibuat</th>
                        <th>Dilewati</th>
                        <th>Error</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($batches as $batch)
                        <tr>
                            <td class="small">{{ $batch->created_at?->format('d-m-Y H:i') }}</td>
                            <td class="small">{{ $batch->original_name }}</td>
                            <td class="small">{{ $batch->user?->name ?? '-' }}</td>
                            <td><span class="badge text-bg-secondary">{{ $batch->status }}</span></td>
                            <td class="small">{{ $batch->total_rows }}</td>
                            <td class="small">{{ $batch->imported_rows }}</td>
                            <td class="small">{{ $batch->skipped_rows }}</td>
                            <td class="small">{{ $batch->error_rows }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Belum ada batch impor.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
