@extends('layouts.app')

@section('title', 'Detail Penugasan Saya')

@section('page-header')
    <x-page-header :title="'Penugasan '.$assignment->displayNumber()" :subtitle="'Jadwal '.($assignment->schedule?->displayNumber() ?? '-').' - '.$assignment->roleLabel()">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Penugasan Saya', 'url' => route('assessor-assignments.my.index')],
                ['label' => $assignment->displayNumber()],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('assessor-assignments.my.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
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
                    <span>Informasi Penugasan</span>
                    <x-assignment-status :status="$assignment->status" />
                </div>
                <div class="card-body">
                    <div class="row g-3 small">
                        <div class="col-md-6">
                            <div class="text-muted">Nomor Penugasan</div>
                            <div class="fw-semibold font-monospace">{{ $assignment->displayNumber() }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Peran</div>
                            <div><x-assignment-role :role="$assignment->role" /></div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Nomor Jadwal</div>
                            <div class="fw-semibold font-monospace">{{ $assignment->schedule?->displayNumber() ?? '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Skema Sertifikasi</div>
                            <div class="fw-semibold">{{ $assignment->schedule?->scheme?->name ?? '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Tanggal dan Waktu</div>
                            <div class="fw-semibold">{{ $assignment->schedule?->assessment_date?->format('d-m-Y') ?? '-' }}</div>
                            <div class="text-muted">{{ substr((string) $assignment->schedule?->start_time, 0, 5) }} - {{ substr((string) $assignment->schedule?->end_time, 0, 5) }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Lokasi TUK</div>
                            <div class="fw-semibold">{{ $assignment->schedule?->tuk?->name ?? $assignment->schedule?->tuk_name_snapshot ?? '-' }}</div>
                            <div class="text-muted">{{ $assignment->schedule?->location_name ?: '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Jumlah Peserta</div>
                            <div class="fw-semibold">{{ $assignment->schedule?->scheduleApplicants->count() ?? 0 }} peserta</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Catatan Admin</div>
                            <div>{{ $assignment->assignment_notes ?: '-' }}</div>
                        </div>
                    </div>

                    @if ($assignment->rejection_reason)
                        <div class="alert alert-danger small mt-3 mb-0">Alasan penolakan: {{ $assignment->rejection_reason }}</div>
                    @endif
                    @if ($assignment->replacement_reason)
                        <div class="alert alert-warning small mt-3 mb-0">Alasan penggantian: {{ $assignment->replacement_reason }}</div>
                    @endif
                    @if ($assignment->cancellation_reason)
                        <div class="alert alert-secondary small mt-3 mb-0">Alasan pembatalan: {{ $assignment->cancellation_reason }}</div>
                    @endif
                </div>
            </div>

            <div class="card sim-card mt-3">
                <div class="card-header">Peserta pada Penugasan</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Nomor Pendaftaran</th>
                                <th>Asesi</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($assignment->schedule?->scheduleApplicants ?? [] as $participant)
                                <tr>
                                    <td class="font-monospace small">{{ $participant->registration?->registration_number ?? '-' }}</td>
                                    <td class="small">{{ $participant->registration?->applicant?->name ?? '-' }}</td>
                                    <td><x-schedule-participant-status :status="$participant->status" /></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">Belum ada peserta pada jadwal ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card sim-card mt-3">
                <div class="card-header">Riwayat Penugasan</div>
                <div class="card-body">
                    <div class="list-group list-group-flush">
                        @forelse ($assignment->histories as $history)
                            <div class="list-group-item px-0">
                                <div class="d-flex justify-content-between gap-2">
                                    <div class="fw-semibold small">{{ $history->actionLabel() }}</div>
                                    <div class="text-muted small text-nowrap">{{ $history->acted_at?->format('d-m-Y H:i') }}</div>
                                </div>
                                <div class="small">{{ $history->notes ?: '-' }}</div>
                                <div class="small text-muted">Oleh {{ $history->actor?->name ?? 'Sistem' }}</div>
                            </div>
                        @empty
                            <div class="text-muted small">Belum ada riwayat.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            @if ($canRespond)
                <div class="card sim-card border-primary">
                    <div class="card-header">Respons Penugasan</div>
                    <div class="card-body d-grid gap-2">
                        <p class="small text-muted">Pastikan Anda tidak memiliki jadwal lain pada waktu yang sama sebelum menerima penugasan.</p>
                        <form method="POST" action="{{ route('assessor-assignments.my.accept', $assignment) }}">
                            @csrf
                            <button class="btn btn-success w-100"><i class="bi bi-check2-circle me-1"></i> Terima Penugasan</button>
                        </form>
                    </div>
                </div>

                <div class="card sim-card mt-3 border-danger">
                    <div class="card-header text-danger">Tolak Penugasan</div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('assessor-assignments.my.reject', $assignment) }}">
                            @csrf
                            <label for="rejection_reason" class="form-label small fw-semibold">Alasan penolakan <span class="text-danger">*</span></label>
                            <textarea id="rejection_reason" name="rejection_reason" rows="3" class="form-control @error('rejection_reason') is-invalid @enderror" required>{{ old('rejection_reason') }}</textarea>
                            @error('rejection_reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <button class="btn btn-outline-danger w-100 mt-2">Kirim Penolakan</button>
                        </form>
                    </div>
                </div>
            @else
                <div class="card sim-card">
                    <div class="card-header">Status Respons</div>
                    <div class="card-body small text-muted">
                        Penugasan ini sudah tidak menunggu respons. Hubungi Admin LSP bila perlu perubahan.
                    </div>
                </div>
            @endif

            <div class="card sim-card mt-3">
                <div class="card-header">Jejak Waktu</div>
                <div class="card-body small">
                    <div class="d-flex justify-content-between"><span class="text-muted">Ditawarkan</span><span>{{ $assignment->assigned_at?->format('d-m-Y H:i') ?? '-' }}</span></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Direspons</span><span>{{ $assignment->responded_at?->format('d-m-Y H:i') ?? '-' }}</span></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Diterima</span><span>{{ $assignment->accepted_at?->format('d-m-Y H:i') ?? '-' }}</span></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Dikonfirmasi</span><span>{{ $assignment->confirmed_at?->format('d-m-Y H:i') ?? '-' }}</span></div>
                </div>
            </div>
        </div>
    </div>
@endsection
