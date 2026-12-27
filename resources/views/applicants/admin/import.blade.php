@extends('layouts.app')

@section('title', 'Impor Data Asesi')

@section('page-header')
    <x-page-header title="Impor Data Asesi" subtitle="Unggah CSV atau XLSX, tinjau validasi dan duplikat, lalu konfirmasi impor.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Master Asesi', 'url' => route('applicants.index')],
                ['label' => 'Impor Data Asesi'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('applicants.import.template', ['format' => 'xlsx']) }}" class="btn btn-outline-success">
                <i class="bi bi-file-earmark-excel me-1"></i> Template Excel
            </a>
            <a href="{{ route('applicants.import.template') }}" class="btn btn-outline-secondary">
                <i class="bi bi-filetype-csv me-1"></i> Template CSV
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
                <div class="card-header">Unggah CSV / Excel</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('applicants.import.preview') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3">
                            <label for="file" class="form-label fw-semibold">Berkas Impor <span class="text-danger">*</span></label>
                            <input type="file" class="form-control @error('file') is-invalid @enderror" id="file" name="file" accept=".csv,.xlsx,.txt,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
                            <div class="form-text">Maksimal {{ (int) config('sim_serti.applicant_import_max_kb', 5120) }} KB. Format CSV atau XLSX.</div>
                            @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="mode" class="form-label fw-semibold">Mode Impor</label>
                            <select class="form-select" id="mode" name="mode">
                                <option value="add_only" @selected(old('mode', 'add_only') === 'add_only')>Tambah data baru saja (aman, tidak menimpa)</option>
                                <option value="update_limited" @selected(old('mode') === 'update_limited')>Tambah baru + perbarui kolom terbatas</option>
                            </select>
                            <div class="form-text">Mode pembaruan hanya mengubah nomor HP, alamat, pendidikan, pekerjaan, dan instansi. Identitas (NIK, nama, email, tanggal lahir) tidak ditimpa.</div>
                        </div>
                        <div class="form-check mb-3">
                            <input type="hidden" name="create_account" value="0">
                            <input class="form-check-input" type="checkbox" id="create_account" name="create_account" value="1" @checked(old('create_account', '1') == '1')>
                            <label class="form-check-label small" for="create_account">
                                Buat akun Asesi nonaktif dan kirim undangan aktivasi email (tanpa password default).
                            </label>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search me-1"></i> Unggah CSV / Pratinjau Validasi
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card sim-card h-100">
                <div class="card-header">Kolom Template Impor Asesi (11 kolom)</div>
                <div class="card-body">
                    <p class="small text-muted">Kolom yang dikenali (urutan bebas, nama header sesuai template):</p>
                    <div class="d-flex flex-wrap gap-1">
                        @foreach ($templateLabels as $label)
                            <span class="badge text-bg-light font-monospace">{{ $label }}</span>
                        @endforeach
                    </div>
                    <p class="small text-muted mt-3 mb-1">Header domain lengkap (legacy CSV 29 kolom, kompatibel):</p>
                    <div class="d-flex flex-wrap gap-1">
                        @foreach ($headers as $header)
                            <span class="badge text-bg-light font-monospace">{{ $header }}</span>
                        @endforeach
                    </div>
                    <ul class="small text-muted mt-3 mb-0">
                        <li>NIK harus 16 digit unik; email harus unik.</li>
                        <li>Baris duplikat/error dilewati dan tidak menimpa data yang sudah ada pada mode aman.</li>
                        <li>Batch di atas {{ (int) config('sim_serti.applicant_import_queue_threshold', 100) }} baris diproses melalui antrean (chunk {{ (int) config('sim_serti.applicant_import_chunk_size', 100) }} baris).</li>
                        <li>Berkas disimpan pada penyimpanan privat dan aksi operator tercatat di audit log.</li>
                        <li>Impor akun tidak pernah memberi role selain <code>asesi</code> dan tidak memakai password default.</li>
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
                                    <a href="{{ route('applicants.import.report', ['token' => $batch->token]) }}" class="btn btn-sm btn-outline-secondary">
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
