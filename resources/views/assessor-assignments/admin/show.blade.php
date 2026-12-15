@extends('layouts.app')

@section('title', 'Detail Penugasan Asesor')

@section('page-header')
    <x-page-header :title="'Penugasan '.$schedule->displayNumber()" :subtitle="'Kelola asesor untuk '.$schedule->displayTitle()">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Penugasan Asesor', 'url' => route('assessor-assignments.index')],
                ['label' => $schedule->displayNumber()],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('assessor-assignments.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
            @if ($canCreate)
                <a href="{{ route('assessor-assignments.create', $schedule) }}" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i> Tugaskan Asesor</a>
            @endif
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <div class="fw-semibold mb-1">Periksa kembali data penugasan:</div>
            <ul class="mb-0 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card sim-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Informasi Jadwal</span>
                    <x-schedule-status :status="$schedule->status" />
                </div>
                <div class="card-body">
                    <div class="row g-3 small">
                        <div class="col-md-6">
                            <div class="text-muted">Nomor Jadwal</div>
                            <div class="fw-semibold font-monospace">{{ $schedule->displayNumber() }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Skema / Versi</div>
                            <div class="fw-semibold">{{ $schedule->scheme?->name ?? $schedule->scheme_name_snapshot ?? '-' }}</div>
                            <div class="text-muted">{{ $schedule->scheme?->code }} &middot; {{ $schedule->schemeVersion?->version ?? $schedule->scheme_version_snapshot ?? '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Mitra / TUK</div>
                            <div class="fw-semibold">{{ $schedule->mitra?->name ?? '-' }}</div>
                            <div class="text-muted">{{ $schedule->tuk?->name ?? $schedule->tuk_name_snapshot ?? '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Tanggal dan Waktu</div>
                            <div class="fw-semibold">{{ $schedule->assessment_date?->format('d-m-Y') ?? '-' }}</div>
                            <div class="text-muted">{{ substr((string) $schedule->start_time, 0, 5) }} - {{ substr((string) $schedule->end_time, 0, 5) }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Peserta</div>
                            <div class="fw-semibold">{{ $schedule->scheduleApplicants->count() }} peserta</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Lokasi</div>
                            <div class="fw-semibold">{{ $schedule->location_name ?: '-' }}</div>
                            <div class="text-muted">{{ $schedule->room_name ? 'Ruang '.$schedule->room_name : '' }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card sim-card mt-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Asesor Ditugaskan</span>
                    <span class="badge text-bg-light fw-normal">{{ $assignments->count() }} penugasan</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Nomor / Peran</th>
                                <th>Asesor</th>
                                <th>Kualifikasi & Kewenangan</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($assignments as $assignment)
                                <tr>
                                    <td class="small">
                                        <div class="font-monospace">{{ $assignment->displayNumber() }}</div>
                                        <x-assignment-role :role="$assignment->role" class="mt-1" />
                                    </td>
                                    <td class="small">
                                        <div class="fw-semibold">{{ $assignment->assessor?->displayName() ?? '-' }}</div>
                                        <div class="text-muted font-monospace">{{ $assignment->assessor?->registration_number ?? '-' }}</div>
                                        <div class="text-muted">{{ $assignment->assessor?->mitra?->name ?? '-' }}</div>
                                        @if ($assignment->assignment_notes)
                                            <div class="text-muted">Catatan: {{ $assignment->assignment_notes }}</div>
                                        @endif
                                    </td>
                                    <td class="small">
                                        <div>Kualifikasi aktif: <strong>{{ $assignment->assessor?->qualifications->where('is_active', true)->count() ?? 0 }}</strong></div>
                                        @php($authority = $assignment->assessor?->assessorSchemes->firstWhere('scheme_id', $schedule->scheme_id))
                                        <div>
                                            Kewenangan skema:
                                            @if ($authority && $authority->is_active)
                                                <span class="badge text-bg-success">Aktif</span>
                                                @if ($authority->expires_at)
                                                    <span class="text-muted">s.d. {{ $authority->expires_at->format('d-m-Y') }}</span>
                                                @endif
                                            @else
                                                <span class="badge text-bg-danger">Tidak Ada</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="small">
                                        <x-assignment-status :status="$assignment->status" />
                                        @if ($assignment->rejection_reason)
                                            <div class="text-danger">Alasan tolak: {{ $assignment->rejection_reason }}</div>
                                        @endif
                                        @if ($assignment->replacement_reason)
                                            <div class="text-warning-emphasis">Alasan ganti: {{ $assignment->replacement_reason }}</div>
                                        @endif
                                        @if ($assignment->cancellation_reason)
                                            <div class="text-muted">Alasan batal: {{ $assignment->cancellation_reason }}</div>
                                        @endif
                                        @if ($assignment->responded_at)
                                            <div class="text-muted">Respons {{ $assignment->responded_at->format('d-m-Y H:i') }}</div>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap">
                                        @can('confirm', $assignment)
                                            @if (in_array($assignment->status, [\App\Enums\AssessorAssignmentStatus::Pending, \App\Enums\AssessorAssignmentStatus::Offered, \App\Enums\AssessorAssignmentStatus::Accepted], true))
                                                <form method="POST" action="{{ route('assessor-assignments.confirm', $assignment) }}" class="d-inline">
                                                    @csrf
                                                    <button class="btn btn-sm btn-outline-success" title="Konfirmasi"><i class="bi bi-check2-circle"></i></button>
                                                </form>
                                            @endif
                                        @endcan
                                        @can('replace', $assignment)
                                            <button class="btn btn-sm btn-outline-warning" data-bs-toggle="collapse" data-bs-target="#replace-{{ $assignment->id }}" title="Ganti asesor"><i class="bi bi-arrow-repeat"></i></button>
                                        @endcan
                                        @can('cancel', $assignment)
                                            <button class="btn btn-sm btn-outline-danger" data-bs-toggle="collapse" data-bs-target="#cancel-{{ $assignment->id }}" title="Batalkan"><i class="bi bi-x-octagon"></i></button>
                                        @endcan
                                    </td>
                                </tr>
                                @can('replace', $assignment)
                                    <tr class="collapse" id="replace-{{ $assignment->id }}">
                                        <td colspan="5" class="bg-warning-subtle">
                                            <form method="POST" action="{{ route('assessor-assignments.replace', $assignment) }}" class="row g-2 align-items-end">
                                                @csrf
                                                <div class="col-md-4">
                                                    <label class="form-label small fw-semibold">Asesor Pengganti</label>
                                                    <select name="assessor_id" class="form-select form-select-sm" required>
                                                        <option value="">Pilih asesor</option>
                                                        @foreach ($assessors as $assessor)
                                                            <option value="{{ $assessor->id }}">{{ $assessor->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label small fw-semibold">Peran</label>
                                                    <select name="role" class="form-select form-select-sm" required>
                                                        @foreach ($roles as $value => $label)
                                                            <option value="{{ $value }}" @selected($assignment->role?->value === $value)>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-5">
                                                    <label class="form-label small fw-semibold">Alasan Penggantian</label>
                                                    <input type="text" name="reason" class="form-control form-control-sm" required>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" name="acknowledge_review" value="1" id="ack-replace-{{ $assignment->id }}">
                                                        <label class="form-check-label small" for="ack-replace-{{ $assignment->id }}">Saya telah memeriksa kelayakan asesor pengganti (wajib bila perlu pemeriksaan manual).</label>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <button class="btn btn-sm btn-warning">Simpan Penggantian</button>
                                                </div>
                                            </form>
                                        </td>
                                    </tr>
                                @endcan
                                @can('cancel', $assignment)
                                    <tr class="collapse" id="cancel-{{ $assignment->id }}">
                                        <td colspan="5" class="bg-danger-subtle">
                                            <form method="POST" action="{{ route('assessor-assignments.cancel', $assignment) }}" class="row g-2 align-items-end">
                                                @csrf
                                                <div class="col-md-9">
                                                    <label class="form-label small fw-semibold">Alasan Pembatalan</label>
                                                    <input type="text" name="reason" class="form-control form-control-sm" required>
                                                </div>
                                                <div class="col-md-3">
                                                    <button class="btn btn-sm btn-danger w-100">Batalkan Penugasan</button>
                                                </div>
                                            </form>
                                        </td>
                                    </tr>
                                @endcan
                                <tr>
                                    <td colspan="5" class="border-0 pt-0">
                                        <details class="small">
                                            <summary class="text-muted">Riwayat {{ $assignment->displayNumber() }}</summary>
                                            <div class="list-group list-group-flush mt-2">
                                                @forelse ($assignment->histories as $history)
                                                    <div class="list-group-item px-0 py-1">
                                                        <div class="d-flex justify-content-between gap-2">
                                                            <span class="fw-semibold">{{ $history->actionLabel() }}</span>
                                                            <span class="text-muted text-nowrap">{{ $history->acted_at?->format('d-m-Y H:i') }}</span>
                                                        </div>
                                                        <div>{{ $history->notes ?: '-' }}</div>
                                                        <div class="text-muted">Oleh {{ $history->actor?->name ?? 'Sistem' }}</div>
                                                    </div>
                                                @empty
                                                    <div class="text-muted">Belum ada riwayat.</div>
                                                @endforelse
                                            </div>
                                        </details>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">Belum ada asesor yang ditugaskan pada jadwal ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card sim-card border-{{ $readiness['is_ready'] ? 'success' : 'warning' }}">
                <div class="card-header">Kesiapan Penugasan</div>
                <div class="card-body small">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Asesor aktif</span>
                        <span class="fw-semibold">{{ $readiness['active_count'] }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Terkonfirmasi/diterima</span>
                        <span class="fw-semibold">{{ $readiness['ready_count'] }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Minimum asesor</span>
                        <span class="fw-semibold">{{ $readiness['minimum_assessor_count'] }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Asesor utama</span>
                        <span class="fw-semibold">{{ $readiness['ready_lead_present'] ? 'Tersedia' : 'Belum tersedia' }}</span>
                    </div>
                    @if ($readiness['is_ready'])
                        <div class="alert alert-success mb-0 py-2">Ketentuan penugasan terpenuhi. Asesmen dapat dimulai.</div>
                    @else
                        <div class="alert alert-warning mb-0 py-2">
                            <ul class="mb-0 ps-3">
                                @foreach ($readiness['reasons'] as $reason)
                                    <li>{{ $reason }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </div>

            @if ($canManageRequirements)
                <div class="card sim-card mt-3">
                    <div class="card-header">Ketentuan Jumlah Asesor</div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('assessor-assignments.requirements.update', $schedule) }}" class="row g-2">
                            @csrf
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Jumlah Asesor Minimum</label>
                                <input type="number" name="minimum_assessor_count" class="form-control form-control-sm" min="1" max="20"
                                       value="{{ old('minimum_assessor_count', $readiness['minimum_assessor_count']) }}" required>
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="required_lead_assessor" value="1" id="required-lead"
                                           @checked(old('required_lead_assessor', $readiness['required_lead_assessor']))>
                                    <label class="form-check-label small" for="required-lead">Wajib memiliki asesor utama</label>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Catatan SOP</label>
                                <textarea name="notes" rows="2" class="form-control form-control-sm">{{ old('notes', $readiness['requirement']->notes) }}</textarea>
                            </div>
                            <div class="col-12">
                                <button class="btn btn-sm btn-primary w-100">Simpan Ketentuan</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            <div class="card sim-card mt-3">
                <div class="card-header">Peserta Jadwal</div>
                <div class="card-body small">
                    @forelse ($schedule->scheduleApplicants as $participant)
                        <div class="d-flex justify-content-between border-bottom py-1">
                            <span>{{ $participant->registration?->applicant?->name ?? '-' }}</span>
                            <span class="text-muted font-monospace">{{ $participant->registration?->registration_number ?? '-' }}</span>
                        </div>
                    @empty
                        <div class="text-muted">Belum ada peserta.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
