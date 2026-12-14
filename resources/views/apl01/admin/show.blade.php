@extends('layouts.app')

@section('title', 'Detail APL-01')

@section('page-header')
    <x-page-header :title="'Formulir '.$form->displayNumber()" subtitle="Periksa data, dokumen, dan riwayat formulir APL-01.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Pemeriksaan APL-01', 'url' => route('apl01.index')],
                ['label' => $form->displayNumber()],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @can('apl01.print', $form)
                <a href="{{ route('apl01.pdf', $form) }}" class="btn btn-outline-primary" target="_blank" rel="noopener">
                    <i class="bi bi-file-earmark-pdf me-1"></i> Cetak PDF
                </a>
            @endcan
            <a href="{{ route('apl01.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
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

    @if ($form->review_notes)
        <div class="alert {{ $form->status === \App\Enums\FormStatus::Rejected ? 'alert-danger' : 'alert-warning' }}">
            <div class="fw-semibold"><i class="bi bi-chat-left-text-fill me-1"></i> Catatan Admin LSP</div>
            <div class="small">{{ $form->review_notes }}</div>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card sim-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Data Formulir</span>
                    <x-apl01-status :status="$form->status" />
                </div>
                <div class="card-body">
                    <dl class="row mb-0 small">
                        <dt class="col-sm-4 text-muted">Nomor Formulir</dt>
                        <dd class="col-sm-8 font-monospace fw-semibold">{{ $form->displayNumber() }}</dd>

                        <dt class="col-sm-4 text-muted">Nomor Pendaftaran</dt>
                        <dd class="col-sm-8 font-monospace">{{ $form->registration?->registration_number }}</dd>

                        <dt class="col-sm-4 text-muted">Versi / Status</dt>
                        <dd class="col-sm-8">{{ $form->form_version }} &middot; {{ $form->status->label() }}</dd>

                        <dt class="col-sm-4 text-muted">Skema</dt>
                        <dd class="col-sm-8">
                            {{ $form->registration?->scheme?->name ?? '-' }}
                            <span class="text-muted font-monospace">({{ $form->registration?->scheme?->code }})</span>
                        </dd>

                        <dt class="col-sm-4 text-muted">Mitra / TUK</dt>
                        <dd class="col-sm-8">
                            {{ $form->registration?->mitra?->name ?? '-' }} /
                            {{ $form->registration?->tuk?->name ?? '-' }}
                        </dd>

                        <dt class="col-sm-4 text-muted">Tujuan Permohonan</dt>
                        <dd class="col-sm-8">{{ $form->purposeLabel() }}</dd>

                        <dt class="col-sm-4 text-muted">Diajukan</dt>
                        <dd class="col-sm-8">{{ $form->submitted_at?->format('d-m-Y H:i') ?? '-' }}</dd>

                        <dt class="col-sm-4 text-muted">Diverifikasi</dt>
                        <dd class="col-sm-8">
                            {{ $form->reviewed_at?->format('d-m-Y H:i') ?? '-' }}
                            @if ($form->reviewer) oleh {{ $form->reviewer->name }} @endif
                        </dd>
                    </dl>
                </div>
            </div>

            <div class="card sim-card mt-3">
                <div class="card-header">Data Pribadi</div>
                <div class="card-body">
                    <dl class="row mb-0 small">
                        <dt class="col-sm-4 text-muted">Nama Lengkap</dt><dd class="col-sm-8">{{ $personal['name'] ?? '-' }}</dd>
                        <dt class="col-sm-4 text-muted">NIK</dt><dd class="col-sm-8 font-monospace">{{ $personal['nik'] ?? '-' }}</dd>
                        <dt class="col-sm-4 text-muted">Tempat / Tanggal Lahir</dt><dd class="col-sm-8">{{ $personal['birth_place'] ?? '-' }} / {{ $personal['birth_date'] ?? '-' }}</dd>
                        <dt class="col-sm-4 text-muted">Jenis Kelamin</dt><dd class="col-sm-8">{{ ($personal['gender'] ?? null) === 'L' ? 'Laki-laki' : (($personal['gender'] ?? null) === 'P' ? 'Perempuan' : '-') }}</dd>
                        <dt class="col-sm-4 text-muted">Alamat</dt><dd class="col-sm-8">{{ $personal['address'] ?? '-' }}</dd>
                        <dt class="col-sm-4 text-muted">Provinsi / Kota</dt><dd class="col-sm-8">{{ $personal['province'] ?? '-' }} / {{ $personal['city'] ?? '-' }}</dd>
                        <dt class="col-sm-4 text-muted">Kecamatan / Desa</dt><dd class="col-sm-8">{{ $personal['district'] ?? '-' }} / {{ $personal['village'] ?? '-' }}</dd>
                        <dt class="col-sm-4 text-muted">Kode Pos</dt><dd class="col-sm-8">{{ $personal['postal_code'] ?? '-' }}</dd>
                        <dt class="col-sm-4 text-muted">Telepon / Email</dt><dd class="col-sm-8">{{ $personal['phone'] ?? '-' }} / {{ $personal['email'] ?? '-' }}</dd>
                        <dt class="col-sm-4 text-muted">Pendidikan</dt><dd class="col-sm-8">{{ $personal['education_level'] ?? '-' }}{{ ! empty($personal['education_institution']) ? ' - '.$personal['education_institution'] : '' }}</dd>
                    </dl>
                </div>
            </div>

            <div class="card sim-card mt-3">
                <div class="card-header">Data Pekerjaan</div>
                <div class="card-body">
                    <dl class="row mb-0 small">
                        <dt class="col-sm-4 text-muted">Status Pekerjaan</dt><dd class="col-sm-8">{{ $employmentLabels[$employment['status'] ?? ''] ?? '-' }}</dd>
                        <dt class="col-sm-4 text-muted">Perusahaan/Instansi</dt><dd class="col-sm-8">{{ $employment['company_name'] ?? '-' }}</dd>
                        <dt class="col-sm-4 text-muted">Jabatan</dt><dd class="col-sm-8">{{ $employment['position'] ?? '-' }}</dd>
                        <dt class="col-sm-4 text-muted">Alamat Perusahaan</dt><dd class="col-sm-8">{{ $employment['company_address'] ?? '-' }}</dd>
                        <dt class="col-sm-4 text-muted">Telepon / Email</dt><dd class="col-sm-8">{{ $employment['company_phone'] ?? '-' }} / {{ $employment['company_email'] ?? '-' }}</dd>
                        <dt class="col-sm-4 text-muted">Bidang Usaha</dt><dd class="col-sm-8">{{ $employment['business_field'] ?? '-' }}</dd>
                        <dt class="col-sm-4 text-muted">Lama Bekerja</dt><dd class="col-sm-8">{{ $employment['years_worked'] ?? '-' }} tahun</dd>
                    </dl>
                </div>
            </div>

            <div class="card sim-card mt-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Dokumen Pendukung</span>
                    <span class="badge text-bg-light fw-normal">{{ $documents->count() }} berkas</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Persyaratan</th>
                                <th scope="col">Berkas</th>
                                <th scope="col">Versi</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($documents as $document)
                                <tr class="{{ $document->is_current ? '' : 'text-muted' }}">
                                    <td class="small">{{ $document->requirement?->name ?? $document->title }}</td>
                                    <td class="small">
                                        <div>{{ $document->original_name }}</div>
                                        <div class="text-muted">{{ $document->mime_type }} &middot; {{ number_format($document->file_size / 1024, 1) }} KB</div>
                                    </td>
                                    <td class="small">v{{ $document->version }}{{ $document->is_current ? '' : ' (lama)' }}</td>
                                    <td>
                                        <span class="badge text-bg-{{ $document->status->badgeClass() }}">{{ $document->status->label() }}</span>
                                        @if ($document->latestVerification)
                                            <div class="text-muted mt-1" style="max-width: 16rem;">
                                                {{ $document->latestVerification->verified_at?->format('d-m-Y H:i') }}
                                                @if ($document->latestVerification->verifier)
                                                    &middot; {{ $document->latestVerification->verifier->name }}
                                                @endif
                                                @if ($document->latestVerification->notes)
                                                    <div>“{{ $document->latestVerification->notes }}”</div>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        @if ($document->isPreviewable())
                                            <a href="{{ route('apl01.documents.preview', [$form, $document->id]) }}" class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" title="Pratinjau">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        @endif
                                        <a href="{{ route('apl01.documents.download', [$form, $document->id]) }}" class="btn btn-sm btn-outline-secondary" title="Unduh">
                                            <i class="bi bi-download"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-4 small">Belum ada dokumen.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @php
                $canVerifyDocuments = in_array($form->status, [\App\Enums\FormStatus::Submitted, \App\Enums\FormStatus::UnderReview, \App\Enums\FormStatus::Revision], true)
                    && auth()->user()?->can('verifyDocument', $form);
                $documentStatuses = [\App\Enums\DocumentStatus::Valid, \App\Enums\DocumentStatus::Invalid, \App\Enums\DocumentStatus::NeedsRevision];
            @endphp

            @if ($canVerifyDocuments)
                <div class="card sim-card mt-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>Verifikasi Dokumen</span>
                        <span class="badge text-bg-light fw-normal">Per berkas</span>
                    </div>
                    <div class="card-body">
                        @if ($errors->has('status') || $errors->has('notes'))
                            <div class="alert alert-danger py-2 small">
                                {{ $errors->first('status') ?: $errors->first('notes') }}
                            </div>
                        @endif

                        @forelse ($currentDocuments as $document)
                            <div class="border rounded-3 p-3 {{ $loop->last ? '' : 'mb-3' }}">
                                <div class="d-flex justify-content-between align-items-start gap-3">
                                    <div class="small">
                                        <div class="fw-semibold">{{ $document->requirement?->name ?? $document->title }}</div>
                                        <div class="text-muted">{{ $document->original_name }} &middot; v{{ $document->version }}</div>
                                    </div>
                                    <span class="badge text-bg-{{ $document->status->badgeClass() }}">{{ $document->status->label() }}</span>
                                </div>

                                @if ($document->latestVerification)
                                    <div class="alert alert-light border small py-2 mt-2 mb-2">
                                        Verifikasi terakhir: <span class="fw-semibold">{{ $document->latestVerification->status->label() }}</span>
                                        pada {{ $document->latestVerification->verified_at?->format('d-m-Y H:i') }}
                                        @if ($document->latestVerification->verifier)
                                            oleh {{ $document->latestVerification->verifier->name }}
                                        @endif
                                        @if ($document->latestVerification->notes)
                                            <div class="text-muted mt-1">{{ $document->latestVerification->notes }}</div>
                                        @endif
                                    </div>
                                @endif

                                <form method="POST" action="{{ route('apl01.documents.verify', [$form, $document->id]) }}" class="row g-2 align-items-end mt-1">
                                    @csrf
                                    @method('PATCH')
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold" for="document-status-{{ $document->id }}">Status</label>
                                        <select class="form-select form-select-sm" id="document-status-{{ $document->id }}" name="status" required>
                                            <option value="">Pilih status</option>
                                            @foreach ($documentStatuses as $documentStatus)
                                                <option value="{{ $documentStatus->value }}">{{ $documentStatus->label() }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-8">
                                        <label class="form-label small fw-semibold" for="document-notes-{{ $document->id }}">Catatan <span class="text-muted">(wajib untuk tidak valid/perlu perbaikan)</span></label>
                                        <textarea class="form-control form-control-sm" id="document-notes-{{ $document->id }}" name="notes" rows="2" maxlength="2000"></textarea>
                                    </div>
                                    <div class="col-12 text-end">
                                        <button type="submit" class="btn btn-sm btn-primary">
                                            <i class="bi bi-check2-square me-1"></i> Simpan Verifikasi Dokumen
                                        </button>
                                    </div>
                                </form>
                            </div>
                        @empty
                            <div class="text-muted small">Belum ada dokumen aktif untuk diverifikasi.</div>
                        @endforelse
                    </div>
                </div>
            @endif

            <div class="card sim-card mt-3">
                <div class="card-header">Riwayat Pemeriksaan</div>
                <div class="card-body">
                    <ol class="list-unstyled mb-0">
                        @forelse ($form->verifications as $verification)
                            <li class="d-flex gap-3 pb-3 {{ $loop->last ? 'pb-0' : '' }}">
                                <div class="text-center" style="width: 1.5rem;">
                                    <span class="d-inline-block rounded-circle bg-primary" style="width: .6rem; height: .6rem; margin-top: .4rem;"></span>
                                </div>
                                <div class="small">
                                    <div class="fw-semibold">{{ $verification->verification_status->label() }}</div>
                                    <div class="text-muted">
                                        {{ $verification->reviewed_at?->format('d-m-Y H:i') }}
                                        @if ($verification->reviewer) &middot; {{ $verification->reviewer->name }} @endif
                                    </div>
                                    @if ($verification->notes)
                                        <div class="text-muted">{{ $verification->notes }}</div>
                                    @endif
                                </div>
                            </li>
                        @empty
                            <li class="text-muted small">Belum ada riwayat pemeriksaan.</li>
                        @endforelse
                    </ol>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card sim-card">
                <div class="card-header">Keputusan Pemeriksaan</div>
                <div class="card-body">
                    @if ($allowedTransitions === [])
                        <div class="alert alert-light border small mb-0">
                            Formulir berstatus {{ $form->status->label() }}. Tidak ada transisi status yang tersedia.
                        </div>
                    @else
                        <form method="POST" action="{{ route('apl01.status', $form) }}">
                            @csrf
                            @method('PATCH')
                            <div class="mb-3">
                                <label for="status" class="form-label fw-semibold">Status Baru</label>
                                <select class="form-select @if ($errors->has('status')) is-invalid @endif" id="status" name="status" required>
                                    <option value="">Pilih status</option>
                                    @foreach ($allowedTransitions as $status)
                                        <option value="{{ $status->value }}" @selected(old('status') === $status->value)>{{ $status->label() }}</option>
                                    @endforeach
                                </select>
                                @if ($errors->has('status'))<div class="invalid-feedback">{{ $errors->first('status') }}</div>@endif
                            </div>
                            <div class="mb-3">
                                <label for="notes" class="form-label fw-semibold">Catatan <span class="text-muted small">(wajib untuk revisi/penolakan)</span></label>
                                <textarea class="form-control @if ($errors->has('notes')) is-invalid @endif" id="notes" name="notes" rows="4" maxlength="2000">{{ old('notes') }}</textarea>
                                @if ($errors->has('notes'))<div class="invalid-feedback">{{ $errors->first('notes') }}</div>@endif
                                <div class="form-text">Catatan dapat dibaca Asesi pada halaman APL-01.</div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-check2-circle me-1"></i> Simpan Keputusan
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="card sim-card mt-3">
                <div class="card-header">Ringkasan Kelengkapan</div>
                <div class="card-body small">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Dokumen wajib</span>
                        <span class="fw-semibold">{{ $currentDocuments->count() }} diunggah</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Pernyataan</span>
                        <span class="fw-semibold">{{ $form->statement_accepted_at ? 'Disetujui' : 'Belum' }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Versi pernyataan</span>
                        <span class="fw-semibold">{{ $form->statement_version ?? '-' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
