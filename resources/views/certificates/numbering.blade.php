@extends('layouts.app')

@section('title', 'Pengaturan Penomoran Sertifikat')

@section('page-header')
    <x-page-header title="Pengaturan Penomoran Sertifikat" subtitle="Format nomor unik, kode organisasi, panjang urutan angka, dan kebijakan reset penomoran sertifikat.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Sertifikat Digital', 'url' => route('certificates.index')],
                ['label' => 'Penomoran'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('certificates.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
            <a href="{{ route('certificates.settings.edit') }}" class="btn btn-outline-primary">
                <i class="bi bi-gear me-1"></i> Pengaturan Umum
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('certificates._flash')

    <div class="alert alert-info small">
        <i class="bi bi-info-circle me-1"></i>
        Placeholder format: <code>KOMSINDO/{scheme}/{year}/{sequence}</code>. Placeholder yang didukung:
        <code>{org}</code>, <code>{scheme}</code>, <code>{year}</code>, <code>{month}</code>, <code>{sequence}</code>.
        Nomor dibuat dalam transaksi terkunci per cakupan; reset hanya memengaruhi nomor berikutnya dan tidak mengubah sertifikat yang sudah terbit.
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card sim-card h-100">
                <div class="card-header bg-transparent fw-semibold">Konfigurasi Penomoran</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('certificates.numbering.update') }}" class="row g-3">
                        @csrf
                        @method('PUT')

                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="organization_code">Kode Organisasi</label>
                            <input id="organization_code" type="text" name="organization_code" maxlength="50" required
                                   class="form-control @error('organization_code') is-invalid @enderror"
                                   value="{{ old('organization_code', $setting->organization_code) }}">
                            @error('organization_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text">Dipakai untuk placeholder <code>{org}</code>.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="number_reset_policy">Kebijakan Reset</label>
                            <select id="number_reset_policy" name="number_reset_policy"
                                    class="form-select @error('number_reset_policy') is-invalid @enderror" required>
                                @foreach ($resetPolicies as $value => $label)
                                    @php
                                        $currentPolicy = old('number_reset_policy', $setting->number_reset_policy instanceof \App\Enums\CertificateNumberResetPolicy
                                            ? $setting->number_reset_policy->value
                                            : $setting->number_reset_policy);
                                    @endphp
                                    <option value="{{ $value }}" @selected($currentPolicy === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('number_reset_policy') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold" for="number_format">Format Nomor Sertifikat</label>
                            <input id="number_format" type="text" name="number_format" maxlength="150" required
                                   class="form-control font-monospace @error('number_format') is-invalid @enderror"
                                   value="{{ old('number_format', $setting->number_format) }}">
                            @error('number_format') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text">Harus memuat placeholder <code>{sequence}</code>.</div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="number_sequence_length">Panjang Urutan Angka</label>
                            <input id="number_sequence_length" type="number" name="number_sequence_length" min="3" max="12" required
                                   class="form-control @error('number_sequence_length') is-invalid @enderror"
                                   value="{{ old('number_sequence_length', $setting->number_sequence_length) }}">
                            @error('number_sequence_length') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text">Antara 3 sampai 12 digit, contoh 6 menghasilkan 000001.</div>
                        </div>

                        <div class="col-12">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Penomoran</button>
                        </div>
                    </form>

                    <hr>

                    <form method="POST" action="{{ route('certificates.numbering.reset') }}"
                          onsubmit="return confirm('Reset seluruh urutan penomoran? Nomor sertifikat yang sudah terbit tidak berubah, tetapi nomor berikutnya dapat memakai urutan dari awal.')">
                        @csrf
                        <div class="fw-semibold mb-1">Reset Urutan Penomoran</div>
                        <p class="small text-muted mb-2">
                            Menghapus seluruh catatan urutan per cakupan. Sistem tetap memeriksa nomor yang sudah terpakai pada tabel sertifikat
                            sehingga nomor sertifikat tetap unik.
                        </p>
                        <button type="submit" class="btn btn-outline-danger btn-sm">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Semua Urutan
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card sim-card h-100">
                <div class="card-header bg-transparent fw-semibold">Urutan Terakhir (50)</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Cakupan</th>
                                <th>Periode</th>
                                <th class="text-end">Urutan</th>
                                <th>Terakhir</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($sequences as $sequence)
                                <tr class="small">
                                    <td class="font-monospace text-break">{{ $sequence->scope_key }}</td>
                                    <td>{{ $sequence->period }}</td>
                                    <td class="text-end">{{ $sequence->sequence }}</td>
                                    <td class="text-nowrap">{{ $sequence->last_generated_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">Belum ada urutan penomoran.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
