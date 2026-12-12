@extends('layouts.app')

@section('title', 'Formulir APL-02')

@section('page-header')
    <x-page-header title="Formulir APL-02" subtitle="Asesmen mandiri untuk pendaftaran {{ $registration->displayNumber() }}.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Pendaftaran Saya', 'url' => route('registrations.my.index')],
                ['label' => 'APL-02'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('apl02.my.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Daftar APL-02
            </a>
            <a href="{{ route('registrations.my.show', $registration) }}" class="btn btn-outline-secondary">
                <i class="bi bi-clipboard-plus me-1"></i> Detail Pendaftaran
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @php
        $isEditable = $form?->isEditableByApplicant() ?? false;
        $canPrint = $form && ($form->isSubmitted() || $form->status->isFinal());
        $nik = $registration->applicant?->maskedNik() ?? '-';
    @endphp

    <div class="alert alert-light border small">
        <i class="bi bi-info-circle me-1"></i>
        Hasil APL-02 adalah <strong>penilaian mandiri Asesi</strong> dan bukan keputusan kompetensi final.
        Status "Diterima Administratif" hanya berarti kelengkapan formulir diterima, bukan penetapan kompeten.
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card sim-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Informasi Formulir</span>
                    @if ($form)
                        <x-apl02-status :status="$form->status" />
                    @endif
                </div>
                <div class="card-body">
                    <dl class="row mb-0 small">
                        <dt class="col-sm-4 text-muted">Nomor Formulir APL-02</dt>
                        <dd class="col-sm-8 font-monospace fw-semibold">{{ $form?->displayNumber() ?? 'Belum dibuat' }}</dd>

                        <dt class="col-sm-4 text-muted">Nomor Pendaftaran</dt>
                        <dd class="col-sm-8 font-monospace">{{ $registration->displayNumber() }}</dd>

                        <dt class="col-sm-4 text-muted">Nama Asesi</dt>
                        <dd class="col-sm-8">{{ $registration->applicant?->name ?? '-' }}</dd>

                        <dt class="col-sm-4 text-muted">NIK (disamarkan)</dt>
                        <dd class="col-sm-8 font-monospace">{{ $nik }}</dd>

                        <dt class="col-sm-4 text-muted">Skema Sertifikasi</dt>
                        <dd class="col-sm-8">
                            <div class="fw-semibold">{{ $registration->scheme?->name ?? '-' }}</div>
                            <div class="text-muted font-monospace">{{ $registration->scheme?->code }}</div>
                        </dd>

                        <dt class="col-sm-4 text-muted">Versi Skema</dt>
                        <dd class="col-sm-8">{{ $registration->schemeVersion?->version ?? $registration->scheme?->version ?? '-' }}</dd>

                        <dt class="col-sm-4 text-muted">Mitra / TUK</dt>
                        <dd class="col-sm-8">{{ $registration->mitra?->name ?? '-' }} / {{ $registration->tuk?->name ?? '-' }}</dd>

                        @if ($form)
                            <dt class="col-sm-4 text-muted">Tanggal Pengisian</dt>
                            <dd class="col-sm-8">{{ $form->started_at?->format('d-m-Y H:i') ?? $form->created_at?->format('d-m-Y H:i') ?? '-' }}</dd>

                            <dt class="col-sm-4 text-muted">Versi Formulir</dt>
                            <dd class="col-sm-8">{{ $form->form_version }} &middot; Pernyataan v{{ config('sim_serti.apl02_statement_version') }}</dd>

                            <dt class="col-sm-4 text-muted">Diajukan</dt>
                            <dd class="col-sm-8">{{ $form->submitted_at?->format('d-m-Y H:i') ?? '-' }}</dd>

                            <dt class="col-sm-4 text-muted">Diperiksa</dt>
                            <dd class="col-sm-8">
                                {{ $form->reviewed_at?->format('d-m-Y H:i') ?? '-' }}
                                @if ($form->reviewer) oleh {{ $form->reviewer->name }} @endif
                            </dd>
                        @endif
                    </dl>
                </div>
            </div>

            @if ($form && $form->review_notes)
                <div class="alert {{ $form->status === \App\Enums\Apl02Status::Rejected ? 'alert-danger' : 'alert-warning' }} mt-3">
                    <div class="fw-semibold"><i class="bi bi-chat-left-text-fill me-1"></i> Catatan Admin LSP</div>
                    <div class="small">{{ $form->review_notes }}</div>
                </div>
            @endif

            @if ($form && $progress)
                <div class="card sim-card mt-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>Progres Pengisian</span>
                        <span class="badge text-bg-light fw-normal">{{ $progress['answered'] }}/{{ $progress['criteria'] }} KUK</span>
                    </div>
                    <div class="card-body">
                        <div class="progress mb-3" style="height: .75rem;">
                            <div class="progress-bar bg-success" style="width: {{ $progress['percentage'] }}%">{{ $progress['percentage'] }}%</div>
                        </div>
                        <div class="row g-2 small mb-3">
                            <div class="col-4"><span class="text-muted d-block">Unit Kompetensi</span><span class="fw-semibold">{{ $progress['units'] }}</span></div>
                            <div class="col-4"><span class="text-muted d-block">Elemen</span><span class="fw-semibold">{{ $progress['elements'] }}</span></div>
                            <div class="col-4"><span class="text-muted d-block">KUK</span><span class="fw-semibold">{{ $progress['criteria'] }}</span></div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col">Unit</th>
                                        <th scope="col" class="text-center">Elemen</th>
                                        <th scope="col" class="text-center">KUK</th>
                                        <th scope="col" class="text-center">Terisi</th>
                                        <th scope="col" class="text-center">Progres</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($progress['unit_rows'] as $row)
                                        <tr>
                                            <td class="small">
                                                <div class="fw-semibold">{{ $row['unit']->code }}</div>
                                                <div class="text-muted">{{ $row['unit']->title }}</div>
                                            </td>
                                            <td class="text-center small">{{ $row['elements'] }}</td>
                                            <td class="text-center small">{{ $row['criteria'] }}</td>
                                            <td class="text-center small">{{ $row['answered'] }}</td>
                                            <td class="text-center small">
                                                <span class="badge text-bg-{{ $row['percentage'] === 100 ? 'success' : ($row['percentage'] > 0 ? 'warning' : 'secondary') }}">
                                                    {{ $row['percentage'] }}%
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                @if ($missing !== [])
                    <div class="alert alert-warning mt-3">
                        <div class="fw-semibold"><i class="bi bi-exclamation-triangle-fill me-1"></i> Penilaian mandiri belum lengkap</div>
                        <div class="small">{{ implode(', ', array_slice($missing, 0, 10)) }}{{ count($missing) > 10 ? ' dan lainnya' : '' }}.</div>
                    </div>
                @endif
            @endif

            @if (! $form)
                <div class="card sim-card mt-3">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-file-earmark-plus fs-1 text-primary d-block mb-3"></i>
                        <h2 class="h5">Formulir APL-02 belum dibuat</h2>
                        <p class="text-muted small mb-4">
                            APL-02 hanya dapat dibuat setelah pendaftaran memiliki nomor dan APL-01 terverifikasi.
                            Formulir akan menampilkan seluruh unit, elemen, dan KUK dari skema pendaftaran.
                        </p>
                        <form method="POST" action="{{ route('apl02.my.store', ['registration' => $registration]) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-plus-circle me-1"></i> Buat Formulir APL-02
                            </button>
                        </form>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-4">
            <div class="card sim-card">
                <div class="card-header">Tindakan</div>
                <div class="card-body d-grid gap-2">
                    @if ($form && $isEditable)
                        <a href="{{ route('apl02.my.edit', ['registration' => $registration]) }}" class="btn btn-primary">
                            <i class="bi bi-pencil-square me-1"></i>
                            {{ $form->status === \App\Enums\Apl02Status::Revision ? 'Perbaiki Jawaban' : 'Lanjutkan Pengisian' }}
                        </a>
                    @endif

                    @if ($form)
                        <a href="{{ route('apl02.my.preview', ['registration' => $registration]) }}" class="btn btn-outline-primary">
                            <i class="bi bi-eye me-1"></i> Pratinjau
                        </a>
                        @if ($canPrint)
                            <a href="{{ route('apl02.my.pdf', ['registration' => $registration]) }}" class="btn btn-outline-secondary" target="_blank" rel="noopener">
                                <i class="bi bi-file-earmark-pdf me-1"></i> Cetak PDF
                            </a>
                        @endif
                    @endif

                    <a href="{{ route('apl02.my.index') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-list-ul me-1"></i> Semua APL-02
                    </a>
                </div>
            </div>

            <div class="card sim-card mt-3">
                <div class="card-header">Alur APL-02</div>
                <div class="card-body small text-muted">
                    <ol class="ps-3 mb-0">
                        <li>Buka unit kompetensi dan baca elemen serta KUK.</li>
                        <li>Pilih K atau BK untuk setiap KUK, lalu isi keterangan/bukti.</li>
                        <li>Unggah dokumen pendukung bila diperlukan.</li>
                        <li>Simpan draf kapan saja dan lanjutkan kapan pun.</li>
                        <li>Ajukan setelah seluruh KUK terisi.</li>
                        <li>Admin LSP dapat meminta revisi atau menerima kelengkapan administratif.</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
@endsection
