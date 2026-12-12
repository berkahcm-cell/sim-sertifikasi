@extends('layouts.app')

@section('title', 'Pratinjau APL-01')

@section('page-header')
    <x-page-header title="Pratinjau Formulir APL-01" subtitle="Periksa seluruh data sebelum mengajukan formulir.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Pendaftaran Saya', 'url' => route('registrations.my.index')],
                ['label' => 'APL-01', 'url' => route('apl01.my.show', ['registration' => $registration])],
                ['label' => 'Pratinjau'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @if ($form->isEditableByApplicant())
                <a href="{{ route('apl01.my.edit', ['registration' => $registration]) }}" class="btn btn-outline-secondary">
                    <i class="bi bi-pencil me-1"></i> Ubah
                </a>
            @endif
            <a href="{{ route('apl01.my.pdf', ['registration' => $registration]) }}" class="btn btn-outline-primary" target="_blank" rel="noopener">
                <i class="bi bi-file-earmark-pdf me-1"></i> Cetak PDF
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @php
        $personal = $form->personalData();
        $employment = $form->employmentData();
        $employmentLabels = (array) config('sim_serti.apl01_employment_statuses', []);
    @endphp

    @if ($missingFields !== [])
        <div class="alert alert-warning">
            <div class="fw-semibold"><i class="bi bi-exclamation-triangle-fill me-1"></i> Formulir belum lengkap</div>
            <div class="small">{{ implode(', ', $missingFields) }}.</div>
        </div>
    @endif

    <div class="card sim-card">
        <div class="card-body p-4 p-md-5">
            <div class="text-center border-bottom pb-4 mb-4">
                <div class="fw-bold fs-5">{{ config('sim_serti.organization') }}</div>
                <div class="text-muted small">Sistem Informasi Manajemen Sertifikasi Kompetensi</div>
                <div class="h6 fw-semibold mt-3 mb-0">FORMULIR PERMOHONAN SERTIFIKASI KOMPETENSI (APL-01)</div>
                <div class="mt-2"><x-apl01-status :status="$form->status" /></div>
            </div>

            <div class="row g-3 small mb-4">
                <div class="col-md-6"><span class="text-muted d-block">Nomor Formulir</span><span class="font-monospace fw-semibold">{{ $form->displayNumber() }}</span></div>
                <div class="col-md-6"><span class="text-muted d-block">Nomor Pendaftaran</span><span class="font-monospace fw-semibold">{{ $registration->displayNumber() }}</span></div>
                <div class="col-md-6"><span class="text-muted d-block">Skema</span><span class="fw-semibold">{{ $registration->scheme?->name }} ({{ $registration->scheme?->code }})</span></div>
                <div class="col-md-6"><span class="text-muted d-block">Tujuan Permohonan</span><span class="fw-semibold">{{ $form->purposeLabel() }}</span></div>
                <div class="col-md-6"><span class="text-muted d-block">Mitra</span><span class="fw-semibold">{{ $registration->mitra?->name ?? '-' }}</span></div>
                <div class="col-md-6"><span class="text-muted d-block">TUK</span><span class="fw-semibold">{{ $registration->tuk?->name ?? '-' }}</span></div>
            </div>

            <h2 class="h6 fw-bold border-bottom pb-2">A. Data Pribadi</h2>
            <div class="row g-2 small mb-4">
                <div class="col-md-6"><span class="text-muted d-block">Nama Lengkap</span>{{ $personal['name'] ?? '-' }}</div>
                <div class="col-md-6"><span class="text-muted d-block">NIK</span><span class="font-monospace">{{ $personal['nik'] ?? '-' }}</span></div>
                <div class="col-md-6"><span class="text-muted d-block">Tempat / Tanggal Lahir</span>{{ $personal['birth_place'] ?? '-' }} / {{ $personal['birth_date'] ?? '-' }}</div>
                <div class="col-md-6"><span class="text-muted d-block">Jenis Kelamin</span>{{ ($personal['gender'] ?? null) === 'L' ? 'Laki-laki' : (($personal['gender'] ?? null) === 'P' ? 'Perempuan' : '-') }}</div>
                <div class="col-12"><span class="text-muted d-block">Alamat</span>{{ $personal['address'] ?? '-' }}</div>
                <div class="col-md-3"><span class="text-muted d-block">Provinsi</span>{{ $personal['province'] ?? '-' }}</div>
                <div class="col-md-3"><span class="text-muted d-block">Kabupaten/Kota</span>{{ $personal['city'] ?? '-' }}</div>
                <div class="col-md-3"><span class="text-muted d-block">Kecamatan</span>{{ $personal['district'] ?? '-' }}</div>
                <div class="col-md-3"><span class="text-muted d-block">Kelurahan/Desa</span>{{ $personal['village'] ?? '-' }}</div>
                <div class="col-md-3"><span class="text-muted d-block">Kode Pos</span>{{ $personal['postal_code'] ?? '-' }}</div>
                <div class="col-md-3"><span class="text-muted d-block">Telepon</span>{{ $personal['phone'] ?? '-' }}</div>
                <div class="col-md-3"><span class="text-muted d-block">Email</span>{{ $personal['email'] ?? '-' }}</div>
                <div class="col-md-3"><span class="text-muted d-block">Pendidikan</span>{{ $personal['education_level'] ?? '-' }}</div>
                <div class="col-md-6"><span class="text-muted d-block">Institusi Pendidikan</span>{{ $personal['education_institution'] ?? '-' }}</div>
            </div>

            <h2 class="h6 fw-bold border-bottom pb-2">B. Data Pekerjaan</h2>
            <div class="row g-2 small mb-4">
                <div class="col-md-6"><span class="text-muted d-block">Status Pekerjaan</span>{{ $employmentLabels[$employment['status'] ?? ''] ?? '-' }}</div>
                <div class="col-md-6"><span class="text-muted d-block">Perusahaan/Instansi</span>{{ $employment['company_name'] ?? '-' }}</div>
                <div class="col-md-6"><span class="text-muted d-block">Jabatan</span>{{ $employment['position'] ?? '-' }}</div>
                <div class="col-md-6"><span class="text-muted d-block">Bidang Usaha</span>{{ $employment['business_field'] ?? '-' }}</div>
                <div class="col-12"><span class="text-muted d-block">Alamat Perusahaan</span>{{ $employment['company_address'] ?? '-' }}</div>
                <div class="col-md-4"><span class="text-muted d-block">Telepon Perusahaan</span>{{ $employment['company_phone'] ?? '-' }}</div>
                <div class="col-md-4"><span class="text-muted d-block">Email Perusahaan</span>{{ $employment['company_email'] ?? '-' }}</div>
                <div class="col-md-4"><span class="text-muted d-block">Lama Bekerja</span>{{ $employment['years_worked'] ?? '-' }} tahun</div>
            </div>

            <h2 class="h6 fw-bold border-bottom pb-2">C. Dokumen Pendukung</h2>
            <ul class="small mb-4">
                @forelse ($form->currentDocuments as $document)
                    <li>{{ $document->requirement?->name ?? $document->title }} &mdash; {{ $document->original_name }} (v{{ $document->version }})</li>
                @empty
                    <li class="text-muted">Belum ada dokumen diunggah.</li>
                @endforelse
            </ul>

            <h2 class="h6 fw-bold border-bottom pb-2">D. Pernyataan Asesi</h2>
            <p class="small">{{ $statement }}</p>
            <div class="small text-muted">
                @if ($form->statement_accepted_at)
                    Disetujui pada {{ $form->statement_accepted_at->format('d-m-Y H:i') }} oleh
                    {{ $form->statementAcceptor?->name ?? $registration->applicant?->name }}.
                    Versi pernyataan: {{ $form->statement_version }}.
                @else
                    Pernyataan belum disetujui.
                @endif
            </div>
        </div>
    </div>

    @if ($form->isEditableByApplicant())
        <div class="card sim-card mt-3">
            <div class="card-header">Ajukan Formulir</div>
            <div class="card-body">
                @if ($missingFields !== [])
                    <div class="alert alert-warning small mb-3">Lengkapi {{ implode(', ', $missingFields) }} sebelum mengajukan.</div>
                @endif
                <form method="POST" action="{{ route('apl01.my.submit', ['registration' => $registration]) }}">
                    @csrf
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" value="1" id="agreement" name="agreement" required>
                        <label class="form-check-label small" for="agreement">
                            Saya menyatakan data yang saya sampaikan benar dan menyetujui pernyataan pada pratinjau ini.
                        </label>
                    </div>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-send me-1"></i> Ajukan Formulir APL-01
                    </button>
                </form>
            </div>
        </div>
    @endif
@endsection
