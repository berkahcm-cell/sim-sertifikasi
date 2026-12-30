@extends('layouts.app')

@section('title', 'Penomoran Dokumen')

@section('page-header')
    <x-page-header title="Penomoran Dokumen" subtitle="Konfigurasi penomoran dokumen fisik per jenis dan periode. Penomoran transaksional, unik, dapat dikunci, dan nomor yang dibatalkan tidak pernah dipakai ulang.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.physical-admin.dashboard')],
                ['label' => 'Penomoran Dokumen'],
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
        Token format yang didukung: <code>{prefix}</code>, <code>{org}</code>, <code>{year}</code>, <code>{period}</code>, <code>{sequence}</code>. Format wajib memuat <code>{sequence}</code>.
        Perubahan konfigurasi tidak mengubah nomor yang sudah terbit. Penomoran ini terintegrasi dengan konfigurasi penomoran aplikasi.
    </div>

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.physical-admin.numbering.index') }}" class="row g-2 align-items-end">
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold" for="period">Periode Tahun</label>
                    <input id="period" type="number" min="2000" max="2100" name="period" class="form-control" value="{{ $year }}">
                </div>
                <div class="col-auto"><button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Tampilkan</button></div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header fw-semibold"><i class="bi bi-123 me-1"></i> Konfigurasi Penomoran Tahun {{ $year }}</div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Jenis Dokumen</th><th>Prefix</th><th>Format</th><th>Urutan Terakhir</th><th>Nomor Terakhir</th><th>Diperbarui</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    @foreach ($types as $type => $label)
                        @php $sequence = $sequences->get($type); $default = $defaults[$type]; @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold small">{{ $label }}</div>
                                <div class="text-muted small">{{ $type }}</div>
                            </td>
                            <td class="small">{{ $sequence?->prefix ?? $default['prefix'] }}</td>
                            <td class="small"><code>{{ $sequence?->format ?? $default['format'] }}</code></td>
                            <td class="small">{{ $sequence?->sequence ?? 0 }}</td>
                            <td class="small">{{ $sequence ? str_replace(['{prefix}','{org}','{year}','{period}','{sequence}'], [$sequence->prefix, $sequence->organization_code, $sequence->period, $sequence->period, str_pad((string) $sequence->sequence, max(1, (int) $sequence->sequence_length), '0', STR_PAD_LEFT)], $sequence->format) : '-' }}</td>
                            <td class="small">{{ $sequence?->updated_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') ?? '-' }}</td>
                            <td>
                                @if (auth()->user()?->can('physical-admin.numbering.manage'))
                                    <button class="btn btn-outline-primary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#num-{{ $type }}">Atur</button>
                                    <div class="collapse mt-2" id="num-{{ $type }}">
                                        <form method="POST" action="{{ route('admin.physical-admin.numbering.update') }}" class="border rounded p-2" style="min-width:300px;">
                                            @csrf
                                            <input type="hidden" name="document_type" value="{{ $type }}">
                                            <input type="hidden" name="period" value="{{ $year }}">
                                            <div class="row g-1">
                                                <div class="col-6"><label class="form-label small">Prefix</label><input type="text" name="prefix" value="{{ $sequence?->prefix ?? $default['prefix'] }}" class="form-control form-control-sm" required maxlength="30"></div>
                                                <div class="col-6"><label class="form-label small">Kode Organisasi</label><input type="text" name="organization_code" value="{{ $sequence?->organization_code ?? $default['organization_code'] }}" class="form-control form-control-sm" required maxlength="30"></div>
                                                <div class="col-12"><label class="form-label small">Format</label><input type="text" name="format" value="{{ $sequence?->format ?? $default['format'] }}" class="form-control form-control-sm" required maxlength="120"></div>
                                                <div class="col-6"><label class="form-label small">Urutan Terakhir</label><input type="number" min="0" name="sequence" value="{{ $sequence?->sequence ?? 0 }}" class="form-control form-control-sm" required></div>
                                                <div class="col-6"><label class="form-label small">Panjang Digit</label><input type="number" min="1" max="10" name="sequence_length" value="{{ $sequence?->sequence_length ?? $default['sequence_length'] }}" class="form-control form-control-sm" required></div>
                                            </div>
                                            <button type="submit" class="btn btn-primary btn-sm mt-2 w-100">Simpan Konfigurasi</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="small text-muted">Hanya lihat</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
