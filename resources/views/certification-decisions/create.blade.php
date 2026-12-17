@extends('layouts.app')

@section('title', 'Buat Draf Keputusan Sertifikasi')

@section('page-header')
    <x-page-header title="Buat Draf Keputusan Sertifikasi" subtitle="Pilih laporan hasil asesmen yang telah memenuhi seluruh 13 pemeriksaan kelayakan. Keputusan tidak dibuat otomatis dari K/BK atau rekomendasi asesor.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Keputusan Sertifikasi', 'url' => route('certification-decisions.index')],
                ['label' => 'Buat Draf'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <div class="fw-semibold mb-1">Periksa kembali data:</div>
            <ul class="mb-0 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="alert alert-info small">
        <i class="bi bi-info-circle me-1"></i>
        Draf keputusan hanya dapat dibuat setelah pendaftaran terverifikasi, APL-01/APL-02 dan dokumen valid, pelaksanaan asesmen selesai, laporan hasil asesmen lengkap beserta bukti, asesor aktif berwenang, dan tidak ada keputusan aktif lain. Menetapkan keputusan final bukan penerbitan sertifikat.
    </div>

    @if ($selectedResult && $selectedEligibility)
        <div class="card sim-card mb-3">
            <div class="card-header fw-semibold">Pemeriksaan Kelayakan Laporan Terpilih</div>
            <div class="card-body">
                <div class="mb-2 small">
                    <span class="fw-semibold font-monospace">{{ $selectedResult->result_number }}</span>
                    &middot; {{ $selectedResult->registration?->applicant?->name ?? '-' }}
                    &middot; {{ $selectedResult->scheme?->name ?? '-' }}
                    &middot;
                    <span class="badge text-bg-{{ $selectedEligibility['eligible'] ? 'success' : 'danger' }}">
                        {{ $selectedEligibility['passed'] }}/{{ $selectedEligibility['total'] }} pemeriksaan valid
                    </span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 4%;">No.</th>
                                <th style="width: 30%;">Pemeriksaan</th>
                                <th style="width: 14%;">Status</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($selectedEligibility['checks'] as $check)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td class="small">{{ $check['label'] }}</td>
                                    <td>
                                        <span class="badge text-bg-{{ $check['status']->badgeClass() }}">{{ $check['status']->label() }}</span>
                                    </td>
                                    <td class="small">{{ $check['message'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <div class="card sim-card mb-3">
        <div class="card-header fw-semibold">Laporan Hasil Asesmen yang Layak</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nomor Laporan</th>
                        <th>Asesi / Pendaftaran</th>
                        <th>Skema</th>
                        <th>Rekomendasi Asesor</th>
                        <th>Status Laporan</th>
                        <th>Kelayakan</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($candidates as $row)
                        @php($result = $row['result'])
                        @php($eligibility = $row['eligibility'])
                        <tr>
                            <td class="font-monospace small">
                                <div>{{ $result->result_number ?? '-' }}</div>
                                <div class="text-muted">{{ $result->execution?->execution_number ?? '-' }}</div>
                            </td>
                            <td class="small">
                                <div class="fw-semibold">{{ $result->registration?->applicant?->name ?? '-' }}</div>
                                <div class="text-muted font-monospace">{{ $result->registration?->registration_number ?? '-' }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $result->scheme?->name ?? '-' }}</div>
                                <div class="text-muted">v{{ $result->schemeVersion?->version ?? '-' }}</div>
                            </td>
                            <td>
                                <span class="badge text-bg-{{ $result->assessor_recommendation?->badgeClass() ?? 'secondary' }}">
                                    {{ $result->assessor_recommendation?->label() ?? '-' }}
                                </span>
                            </td>
                            <td>
                                <span class="badge text-bg-{{ $result->result_status?->badgeClass() ?? 'secondary' }}">
                                    {{ $result->result_status?->label() ?? '-' }}
                                </span>
                            </td>
                            <td class="small">
                                <span class="badge text-bg-success">{{ $eligibility['passed'] }}/{{ $eligibility['total'] }} valid</span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('certification-decisions.create', ['assessment_result_id' => $result->id]) }}" class="btn btn-sm btn-outline-primary">Periksa</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Belum ada laporan hasil asesmen yang memenuhi seluruh pemeriksaan kelayakan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header fw-semibold">Formulir Draf Keputusan</div>
        <div class="card-body">
            @if ($selectedResult)
                <form method="POST" action="{{ route('certification-decisions.store') }}">
                    @csrf
                    <input type="hidden" name="assessment_result_id" value="{{ $selectedResult->id }}">
                    <div class="row g-3">
                        <div class="col-12">
                            <div class="small text-muted">Laporan hasil asesmen terpilih</div>
                            <div class="fw-semibold">
                                {{ $selectedResult->result_number }} &middot; {{ $selectedResult->registration?->applicant?->name ?? '-' }}
                            </div>
                            <div class="small text-muted">
                                Rekomendasi asesor: {{ $selectedResult->assessor_recommendation?->label() ?? '-' }}.
                                Rekomendasi ini tidak otomatis menjadi keputusan sertifikasi.
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Catatan Keputusan (internal)</label>
                            <textarea name="decision_notes" rows="3" class="form-control" maxlength="5000">{{ old('decision_notes') }}</textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Catatan Administratif</label>
                            <textarea name="notes" rows="2" class="form-control" maxlength="5000">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                    <div class="d-flex gap-2 justify-content-end mt-3">
                        <a href="{{ route('certification-decisions.create') }}" class="btn btn-outline-secondary">Batal</a>
                        <button class="btn btn-primary" @disabled(! $selectedEligibility || ! $selectedEligibility['eligible'])>
                            <i class="bi bi-save me-1"></i> Simpan Draf Keputusan
                        </button>
                    </div>
                    @if (! $selectedEligibility || ! $selectedEligibility['eligible'])
                        <div class="small text-danger mt-2">Laporan ini belum memenuhi seluruh pemeriksaan kelayakan sehingga draf belum dapat dibuat.</div>
                    @endif
                </form>
            @else
                <div class="alert alert-secondary small mb-0">
                    Pilih salah satu laporan hasil asesmen yang layak pada tabel di atas dengan tombol <strong>Periksa</strong>, lalu simpan draf keputusan.
                </div>
            @endif
        </div>
    </div>
@endsection
