@extends('layouts.app')

@section('title', 'Konfigurasi Penomoran Dokumen')

@section('page-header')
    <x-page-header title="Konfigurasi Penomoran Dokumen" subtitle="Atur prefix, format nomor, panjang urutan, kode organisasi, dan nomor urut awal per jenis dokumen dan periode. Nomor dibuat atomik dengan transaksi PostgreSQL dan penguncian.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.assessment-admin.dashboard')],
                ['label' => 'Template Dokumen', 'url' => route('admin.assessment-admin.templates.index')],
                ['label' => 'Penomoran'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.assessment-admin.templates.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Template Dokumen</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="alert alert-info small" role="alert">
        <i class="bi bi-info-circle me-1"></i>
        Token format yang didukung: <code>{prefix}</code>, <code>{org}</code>, <code>{year}</code>, <code>{period}</code>, <code>{sequence}</code>.
        Nomor urut di bawah adalah <strong>nilai terakhir yang terpakai</strong>; nomor berikutnya adalah sequence + 1. Perubahan konfigurasi dicatat pada audit log.
    </div>

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.assessment-admin.numbering.edit') }}" class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-semibold" for="numbering-period">Periode</label>
                    <select id="numbering-period" name="period" class="form-select">
                        @foreach ($years as $year)
                            <option value="{{ $year }}" @selected((string) $year === (string) $period)>{{ $year }}</option>
                        @endforeach
                        @if (! in_array((int) $period, $years, true))
                            <option value="{{ $period }}" selected>{{ $period }}</option>
                        @endif
                    </select>
                </div>
                <div class="col-12 col-md-auto">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-arrow-repeat me-1"></i> Tampilkan Periode</button>
                </div>
                <div class="col-12 text-muted small">Periode aktif: <strong>{{ $period }}</strong></div>
            </form>
        </div>
    </div>

    @foreach ($rows as $row)
        @php
            $typeValue = $row['type']->value;
            $preview = \App\Modules\CertificationAdministration\Services\DocumentNumberGenerator::class;
            $sample = str_replace(
                ['{prefix}', '{org}', '{year}', '{period}', '{sequence}'],
                [$row['prefix'], $row['organization_code'], $period, $period, str_pad((string) (((int) $row['sequence']) + 1), max(1, (int) $row['sequence_length']), '0', STR_PAD_LEFT)],
                $row['format'],
            );
        @endphp
        <div class="card sim-card mb-3">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="fw-semibold"><i class="bi bi-123 me-1"></i> {{ $row['label'] }} <span class="text-muted small">({{ $typeValue }})</span></span>
                @if ($row['existing'])
                    <span class="badge text-bg-success">Terkonfigurasi</span>
                @else
                    <span class="badge text-bg-secondary">Memakai bawaan</span>
                @endif
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.assessment-admin.numbering.update') }}" class="row g-2 align-items-end numbering-form" data-preview="{{ $typeValue }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="document_type" value="{{ $typeValue }}">
                    <input type="hidden" name="period" value="{{ $period }}">
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-semibold" for="prefix-{{ $typeValue }}">Prefix</label>
                        <input type="text" id="prefix-{{ $typeValue }}" name="prefix" class="form-control form-control-sm" value="{{ $row['prefix'] }}" maxlength="30" required>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-semibold" for="org-{{ $typeValue }}">Kode Organisasi</label>
                        <input type="text" id="org-{{ $typeValue }}" name="organization_code" class="form-control form-control-sm" value="{{ $row['organization_code'] }}" maxlength="20" required>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-semibold" for="format-{{ $typeValue }}">Format Nomor</label>
                        <input type="text" id="format-{{ $typeValue }}" name="format" class="form-control form-control-sm" value="{{ $row['format'] }}" maxlength="100" required>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-semibold" for="sequence-{{ $typeValue }}">Nomor Terakhir</label>
                        <input type="number" id="sequence-{{ $typeValue }}" name="sequence" min="0" max="999999" class="form-control form-control-sm" value="{{ $row['sequence'] }}" required>
                    </div>
                    <div class="col-6 col-md-1">
                        <label class="form-label small fw-semibold" for="length-{{ $typeValue }}">Panjang</label>
                        <input type="number" id="length-{{ $typeValue }}" name="sequence_length" min="1" max="10" class="form-control form-control-sm" value="{{ $row['sequence_length'] }}" required>
                    </div>
                    <div class="col-6 col-md-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-save me-1"></i> Simpan</button>
                    </div>
                    <div class="col-12">
                        <div class="small text-muted">Contoh nomor berikutnya: <span class="badge text-bg-light border numbering-preview" data-preview="{{ $typeValue }}">{{ $sample }}</span></div>
                    </div>
                </form>
            </div>
        </div>
    @endforeach

    @push('scripts')
    <script>
        document.querySelectorAll('.numbering-form').forEach(function (form) {
            var type = form.getAttribute('data-preview');
            var preview = document.querySelector('.numbering-preview[data-preview="' + type + '"]');
            function render() {
                var prefix = form.querySelector('[name="prefix"]').value;
                var org = form.querySelector('[name="organization_code"]').value;
                var format = form.querySelector('[name="format"]').value;
                var sequence = parseInt(form.querySelector('[name="sequence"]').value || '0', 10) + 1;
                var length = Math.max(1, Math.min(10, parseInt(form.querySelector('[name="sequence_length"]').value || '1', 10)));
                var padded = String(sequence).padStart(length, '0');
                var result = format
                    .replaceAll('{prefix}', prefix)
                    .replaceAll('{org}', org)
                    .replaceAll('{year}', '{{ $period }}')
                    .replaceAll('{period}', '{{ $period }}')
                    .replaceAll('{sequence}', padded);
                preview.textContent = result;
            }
            form.querySelectorAll('input').forEach(function (input) {
                input.addEventListener('input', render);
            });
        });
    </script>
    @endpush
@endsection
