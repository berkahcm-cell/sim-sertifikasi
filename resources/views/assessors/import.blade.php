@extends('layouts.app')

@section('title', 'Import Asesor')

@section('page-header')
    <x-page-header title="Import Asesor" subtitle="Unggah CSV atau XLSX, tinjau validasi dan duplikat, lalu konfirmasi impor asesor.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Manajemen Asesor', 'url' => route('assessors.index')],
                ['label' => 'Import Asesor'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('assessors.import.template') }}" class="btn btn-outline-success">
                <i class="bi bi-file-earmark-excel me-1"></i> Template Excel
            </a>
            <a href="{{ route('assessors.import.template', ['format' => 'csv']) }}" class="btn btn-outline-secondary">
                <i class="bi bi-filetype-csv me-1"></i> Template CSV
            </a>
            <a href="{{ route('assessors.index') }}" class="btn btn-outline-secondary">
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
                <div class="card-header">Unggah CSV / Excel</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('assessors.import.preview') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3">
                            <label for="file" class="form-label fw-semibold">Berkas Impor <span class="text-danger">*</span></label>
                            <input type="file" class="form-control @error('file') is-invalid @enderror" id="file" name="file" accept=".csv,.xlsx,.txt,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
                            <div class="form-text">Maksimal {{ (int) config('sim_serti.assessor_import_max_kb', 5120) }} KB. Format CSV atau XLSX.</div>
                            @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="mode" class="form-label fw-semibold">Mode Impor</label>
                            <select class="form-select" id="mode" name="mode">
                                <option value="add_only" @selected(old('mode', 'add_only') === 'add_only')>Tambah data baru saja (aman, tidak menimpa)</option>
                                <option value="update_limited" @selected(old('mode') === 'update_limited')>Tambah baru + perbarui kolom terbatas</option>
                            </select>
                            <div class="form-text">Mode pembaruan hanya mengubah kontak, alamat, bidang kompetensi, keterangan, dan menambah riwayat otorisasi skema.</div>
                        </div>
                        <div class="form-check mb-3">
                            <input type="hidden" name="create_account" value="0">
                            <input class="form-check-input" type="checkbox" id="create_account" name="create_account" value="1" @checked(old('create_account', '1') == '1')>
                            <label class="form-check-label small" for="create_account">
                                Buat akun Asesor nonaktif dan kirim undangan aktivasi email (tanpa password default).
                            </label>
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
                <div class="card-header">Kolom Template Import Asesor (13 kolom)</div>
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-1">
                        @foreach ($templateLabels as $label)
                            <span class="badge text-bg-light font-monospace">{{ $label }}</span>
                        @endforeach
                    </div>
                    <ul class="small text-muted mt-3 mb-0">
                        <li>Nomor Identitas Asesor dan email wajib unik; NIK (bila diisi) harus unik.</li>
                        <li>Skema Sertifikasi dipisahkan dengan <code>;</code> atau <code>|</code>, diisi kode/nama skema yang ada di master.</li>
                        <li>Asesor hasil impor selalu berstatus <strong>nonaktif</strong> dan tidak pernah diaktifkan otomatis; status yang diminta dicatat pada riwayat.</li>
                        <li>Nomor sertifikat/tanggal otorisasi hanya disimpan sesuai isi berkas; sistem tidak pernah mengarang data sertifikat atau otorisasi.</li>
                        <li>Batch di atas {{ (int) config('sim_serti.assessor_import_queue_threshold', 100) }} baris diproses melalui antrean.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="card sim-card mt-3">
        <div class="card-header">Riwayat Batch Import Asesor</div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Berkas</th>
                        <th>Operator</th>
                        <th>Mode</th>
                        <th>Status</th>
                        <th>Total</th>
                        <th>Dibuat</th>
                        <th>Diperbarui</th>
                        <th>Dilewati</th>
                        <th>Error</th>
                        <th>Laporan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($batches as $batch)
                        <tr>
                            <td class="small">{{ $batch->created_at?->format('d-m-Y H:i') }}</td>
                            <td class="small">
                                {{ $batch->original_name }}
                                <div class="text-muted">{{ strtoupper($batch->original_extension ?: 'csv') }} · {{ number_format((int) $batch->file_size) }} byte</div>
                            </td>
                            <td class="small">{{ $batch->user?->name ?? '-' }}</td>
                            <td class="small">{{ $batch->mode === 'update_limited' ? 'Update terbatas' : 'Tambah baru' }}</td>
                            <td><span class="badge text-bg-secondary">{{ $batch->status }}</span></td>
                            <td class="small">{{ $batch->total_rows }}</td>
                            <td class="small">{{ $batch->imported_rows }}</td>
                            <td class="small">{{ $batch->updated_rows }}</td>
                            <td class="small">{{ $batch->skipped_rows }}</td>
                            <td class="small">{{ $batch->error_rows }}</td>
                            <td class="small">
                                @if ($batch->report_path)
                                    <a href="{{ route('assessors.import.report', ['token' => $batch->token]) }}" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-download"></i>
                                    </a>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center text-muted py-4">Belum ada batch impor.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
