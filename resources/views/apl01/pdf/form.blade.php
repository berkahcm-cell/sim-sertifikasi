<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>APL-01 {{ $form->displayNumber() }}</title>
    <style>
        @page { margin: 26px 32px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #111; line-height: 1.45; }
        h1 { font-size: 14px; margin: 0; text-align: center; }
        h2 { font-size: 11px; margin: 16px 0 6px; border-bottom: 1px solid #333; padding-bottom: 3px; }
        .muted { color: #555; }
        .center { text-align: center; }
        table { width: 100%; border-collapse: collapse; }
        table.meta td { padding: 3px 4px; vertical-align: top; }
        table.data td { padding: 3px 5px; vertical-align: top; border-bottom: 1px solid #e2e2e2; }
        table.data td.label { width: 30%; color: #555; }
        .header { border-bottom: 2px solid #1e3a8a; padding-bottom: 10px; margin-bottom: 14px; }
        .badge { display: inline-block; border: 1px solid #666; padding: 1px 6px; font-size: 9px; }
        .statement { border: 1px solid #999; padding: 8px; margin-top: 6px; }
        .signature { margin-top: 34px; }
        .signature td { width: 50%; text-align: center; padding-top: 40px; }
        .small { font-size: 9px; }
    </style>
</head>
<body>
    @php
        $personal = $form->personalData();
        $employment = $form->employmentData();
        $employmentLabels = (array) config('sim_serti.apl01_employment_statuses', []);
    @endphp

    <div class="header center">
        <div style="font-size: 13px; font-weight: bold;">{{ config('sim_serti.organization') }}</div>
        <div class="muted small">Sistem Informasi Manajemen Sertifikasi Kompetensi</div>
        <h1 style="margin-top: 10px;">FORMULIR PERMOHONAN SERTIFIKASI KOMPETENSI</h1>
        <div class="small">APL-01</div>
    </div>

    <table class="meta">
        <tr>
            <td style="width: 50%;"><span class="muted">Nomor Formulir:</span> <strong>{{ $form->displayNumber() }}</strong></td>
            <td style="width: 50%;"><span class="muted">Nomor Pendaftaran:</span> <strong>{{ $registration->displayNumber() }}</strong></td>
        </tr>
        <tr>
            <td><span class="muted">Versi Formulir:</span> {{ $form->form_version }}</td>
            <td><span class="muted">Status:</span> <span class="badge">{{ $form->status->label() }}</span></td>
        </tr>
        <tr>
            <td><span class="muted">Tanggal Pengajuan:</span> {{ $form->submitted_at?->format('d-m-Y H:i') ?? '-' }} WIB</td>
            <td><span class="muted">Tanggal Cetak:</span> {{ now()->format('d-m-Y H:i') }} WIB</td>
        </tr>
    </table>

    <h2>A. Data Pendaftaran</h2>
    <table class="data">
        <tr><td class="label">Skema Sertifikasi</td><td>{{ $registration->scheme?->name }} ({{ $registration->scheme?->code }})</td></tr>
        <tr><td class="label">Mitra</td><td>{{ $registration->mitra?->name ?? '-' }}</td></tr>
        <tr><td class="label">TUK</td><td>{{ $registration->tuk?->name ?? '-' }}</td></tr>
        <tr><td class="label">Tujuan Permohonan</td><td>{{ $form->purposeLabel() }}{{ $form->purpose === 'other' && data_get($form->data, 'purpose_other') ? ' - '.data_get($form->data, 'purpose_other') : '' }}</td></tr>
    </table>

    <h2>B. Data Pribadi Asesi</h2>
    <table class="data">
        <tr><td class="label">Nama Lengkap</td><td>{{ $personal['name'] ?? '-' }}</td></tr>
        <tr><td class="label">NIK / Nomor Identitas</td><td>{{ $personal['nik'] ?? '-' }}</td></tr>
        <tr><td class="label">Tempat / Tanggal Lahir</td><td>{{ $personal['birth_place'] ?? '-' }} / {{ $personal['birth_date'] ?? '-' }}</td></tr>
        <tr><td class="label">Jenis Kelamin</td><td>{{ ($personal['gender'] ?? null) === 'L' ? 'Laki-laki' : (($personal['gender'] ?? null) === 'P' ? 'Perempuan' : '-') }}</td></tr>
        <tr><td class="label">Alamat Rumah</td><td>{{ $personal['address'] ?? '-' }}</td></tr>
        <tr><td class="label">Provinsi / Kabupaten/Kota</td><td>{{ $personal['province'] ?? '-' }} / {{ $personal['city'] ?? '-' }}</td></tr>
        <tr><td class="label">Kecamatan / Kelurahan/Desa</td><td>{{ $personal['district'] ?? '-' }} / {{ $personal['village'] ?? '-' }}</td></tr>
        <tr><td class="label">Kode Pos</td><td>{{ $personal['postal_code'] ?? '-' }}</td></tr>
        <tr><td class="label">Telepon / Email</td><td>{{ $personal['phone'] ?? '-' }} / {{ $personal['email'] ?? '-' }}</td></tr>
        <tr><td class="label">Pendidikan Terakhir</td><td>{{ $personal['education_level'] ?? '-' }}{{ ! empty($personal['education_institution']) ? ' - '.$personal['education_institution'] : '' }}</td></tr>
    </table>

    <h2>C. Data Pekerjaan</h2>
    <table class="data">
        <tr><td class="label">Status Pekerjaan</td><td>{{ $employmentLabels[$employment['status'] ?? ''] ?? '-' }}</td></tr>
        <tr><td class="label">Perusahaan/Instansi</td><td>{{ $employment['company_name'] ?? '-' }}</td></tr>
        <tr><td class="label">Jabatan</td><td>{{ $employment['position'] ?? '-' }}</td></tr>
        <tr><td class="label">Alamat Perusahaan</td><td>{{ $employment['company_address'] ?? '-' }}</td></tr>
        <tr><td class="label">Telepon / Email Perusahaan</td><td>{{ $employment['company_phone'] ?? '-' }} / {{ $employment['company_email'] ?? '-' }}</td></tr>
        <tr><td class="label">Bidang Usaha</td><td>{{ $employment['business_field'] ?? '-' }}</td></tr>
        <tr><td class="label">Lama Bekerja</td><td>{{ $employment['years_worked'] ?? '-' }} tahun</td></tr>
    </table>

    <h2>D. Dokumen Pendukung</h2>
    <table class="data">
        <tr><td class="label">No.</td><td class="label" style="width: 45%;">Persyaratan</td><td>Nama Berkas / Versi</td></tr>
        @forelse ($form->currentDocuments as $index => $document)
            <tr>
                <td class="label">{{ $index + 1 }}</td>
                <td class="label">{{ $document->requirement?->name ?? $document->title }}</td>
                <td>{{ $document->original_name }} (v{{ $document->version }})</td>
            </tr>
        @empty
            <tr><td colspan="3" class="muted">Belum ada dokumen diunggah.</td></tr>
        @endforelse
    </table>

    <h2>E. Pernyataan Asesi</h2>
    <div class="statement small">{{ $statement }}</div>
    <p class="small muted">
        @if ($form->statement_accepted_at)
            Disetujui pada {{ $form->statement_accepted_at->format('d-m-Y H:i') }} WIB oleh
            {{ $form->statementAcceptor?->name ?? $personal['name'] ?? $registration->applicant?->name }}.
            Versi pernyataan: {{ $form->statement_version }}.
        @else
            Pernyataan belum disetujui.
        @endif
    </p>
    <p class="small muted">Pernyataan ini bukan tanda tangan elektronik tersertifikasi dan dicatat sebagai persetujuan penggunaan data untuk proses sertifikasi sesuai kebijakan privasi LSP.</p>

    <table class="signature">
        <tr>
            <td>
                Asesi<br>
                <span class="muted small">({{ $personal['name'] ?? $registration->applicant?->name }})</span>
            </td>
            <td>
                Admin LSP<br>
                <span class="muted small">({{ $form->reviewer?->name ?? '................................' }})</span>
            </td>
        </tr>
    </table>
</body>
</html>
