@extends('layouts.app')

@section('title', 'Import Unit Kompetensi')

@section('page-header')
    <x-page-header title="Import Unit Kompetensi" subtitle="Unggah CSV, tinjau hasil validasi, lalu konfirmasi sebelum data disimpan.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Unit Kompetensi', 'url' => route('competency-units.index')],
                ['label' => 'Import'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('competency-units.import.history') }}" class="btn btn-outline-secondary">
                <i class="bi bi-clock-history me-1"></i> Riwayat Import
            </a>
            <a href="{{ route('competency-units.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="row g-3">
        <div class="col-12 col-lg-7">
            <div class="card sim-card h-100">
                <div class="card-header">Unggah Berkas CSV</div>
                <div class="card-body">
                    <p class="small text-muted">
                        Format yang didukung saat ini adalah <strong>CSV</strong> (pustaka Excel/PDF belum terpasang).
                        Satu baris mewakili satu KUK (kolom KUK boleh dikosongkan bila hanya mengimpor elemen).
                        Baris dengan unit/element yang sama akan dikelompokkan otomatis menjadi hierarki.
                        Untuk <strong>skema baru</strong>, isi juga kolom <code>scheme_name</code> dan metadata skema lainnya;
                        skema baru dibuat berstatus draft.
                    </p>

                    <form method="POST" action="{{ route('competency-units.import.preview') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3">
                            <label for="file" class="form-label fw-semibold">Berkas CSV <span class="text-danger">*</span></label>
                            <input type="file" class="form-control @error('file') is-invalid @enderror" id="file" name="file"
                                   accept=".csv,text/csv" required>
                            @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Maksimal {{ number_format((int) config('sim_serti.competency_import_max_kb', 5120) / 1024, 0) }} MB.</div>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-search me-1"></i> Pratinjau dan Validasi
                        </button>
                    </form>

                    <hr>

                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('competency-units.import.template') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-file-earmark-arrow-down me-1"></i> Unduh Template CSV
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="card sim-card h-100">
                <div class="card-header">Kolom Wajib Header</div>
                <div class="card-body">
                    <ol class="small text-muted ps-3 mb-3">
                        @foreach ($headers as $header)
                            <li><code>{{ $header }}</code></li>
                        @endforeach
                    </ol>
                    <p class="small text-muted mb-0">
                        Kolom <code>scheme_name</code> s.d. <code>scheme_effective_until</code> opsional dan hanya
                        dipakai bila <code>scheme_code</code> belum terdaftar. Kode skema yang sudah ada akan dipakai
                        tanpa mengubah datanya. Kode unit harus unik dan belum ada di database. Status unit hanya
                        <code>aktif</code> atau <code>nonaktif</code>. Kolom <code>criteria_code</code> dan
                        <code>criteria_description</code> boleh dikosongkan bila hanya mengimpor unit/elemen.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="card sim-card mt-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Import Terakhir</span>
            <a href="{{ route('competency-units.import.history') }}" class="small text-decoration-none">Lihat semua</a>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Waktu</th><th>Aktor</th><th>Ringkasan</th></tr></thead>
                <tbody>
                    @forelse ($history as $entry)
                        <tr>
                            <td class="small text-muted text-nowrap">{{ $entry->created_at?->format('d-m-Y H:i') }}</td>
                            <td class="small">{{ $entry->actor_name ?: 'Sistem' }}</td>
                            <td class="small">{{ $entry->summary }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-4">Belum ada riwayat import.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
