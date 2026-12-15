@extends('layouts.app')

@section('title', 'Kelola Peserta Jadwal')

@section('page-header')
    <x-page-header :title="'Peserta '.$schedule->displayNumber()" :subtitle="$schedule->displayTitle().' - '.$schedule->status->label()">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Jadwal Asesmen', 'url' => route('assessment-schedules.index')],
                ['label' => $schedule->displayNumber(), 'url' => route('assessment-schedules.show', $schedule)],
                ['label' => 'Peserta'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('assessment-schedules.show', $schedule) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Detail Jadwal</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    @if (session('bulk_results'))
        <div class="alert alert-info">
            <div class="fw-semibold mb-2">Hasil penambahan peserta massal</div>
            <ul class="mb-0 small">
                @foreach (session('bulk_results') as $result)
                    <li>
                        <span class="fw-semibold">{{ $result['registration_number'] ?? '#'.$result['registration_id'] }}</span>
                        <span class="badge text-bg-{{ $result['success'] ? 'success' : 'danger' }}">{{ $result['success'] ? 'Berhasil' : 'Gagal' }}</span>
                        {{ $result['message'] }}
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <div class="fw-semibold">Perubahan peserta gagal.</div>
            <ul class="mb-0 small">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card sim-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Peserta Aktif dan Riwayat</span>
                    <span class="badge text-bg-light fw-normal">{{ $participants->count() }}</span>
                </div>
                <div class="list-group list-group-flush">
                    @forelse ($participants as $participant)
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between gap-2">
                                <div>
                                    <div class="fw-semibold small">{{ $participant->registration?->applicant?->name ?? '-' }}</div>
                                    <div class="small text-muted font-monospace">{{ $participant->registration?->registration_number ?? '-' }}</div>
                                </div>
                                <x-schedule-participant-status :status="$participant->status" />
                            </div>

                            @if ($participant->notes)
                                <div class="small text-muted mt-1">{{ $participant->notes }}</div>
                            @endif
                            @if ($participant->cancellation_reason)
                                <div class="small text-danger mt-1">Batal: {{ $participant->cancellation_reason }}</div>
                            @endif

                            @if ($participant->status->occupiesCapacity())
                                <div class="d-flex flex-wrap gap-2 mt-2">
                                    @if (in_array($participant->status, [\App\Enums\ScheduleApplicantStatus::Registered, \App\Enums\ScheduleApplicantStatus::Scheduled], true))
                                        <form method="POST" action="{{ route('assessment-schedules.participants.confirm', [$schedule, $participant]) }}">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-success">Konfirmasi</button>
                                        </form>
                                    @endif

                                    <details class="small">
                                        <summary class="text-danger">Batalkan</summary>
                                        <form method="POST" action="{{ route('assessment-schedules.participants.cancel', [$schedule, $participant]) }}" class="mt-2">
                                            @csrf
                                            <textarea class="form-control form-control-sm mb-1" name="reason" rows="2" placeholder="Alasan pembatalan" required></textarea>
                                            <button class="btn btn-sm btn-danger">Simpan</button>
                                        </form>
                                    </details>

                                    @if ($availableTargets->isNotEmpty())
                                        <details class="small">
                                            <summary class="text-warning-emphasis">Pindahkan</summary>
                                            <form method="POST" action="{{ route('assessment-schedules.participants.transfer', [$schedule, $participant]) }}" class="mt-2">
                                                @csrf
                                                <select class="form-select form-select-sm mb-1" name="target_schedule_id" required>
                                                    <option value="">Jadwal tujuan</option>
                                                    @foreach ($availableTargets as $target)
                                                        <option value="{{ $target->id }}">
                                                            {{ $target->schedule_number }} - {{ $target->assessment_date?->format('d-m-Y') }} ({{ $target->participant_count }}/{{ $target->participant_capacity }})
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <textarea class="form-control form-control-sm mb-1" name="reason" rows="2" placeholder="Alasan pemindahan" required></textarea>
                                                <button class="btn btn-sm btn-warning">Pindahkan</button>
                                            </form>
                                        </details>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="list-group-item text-center text-muted py-4">Belum ada peserta.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card sim-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Pendaftaran Siap Dijadwalkan</span>
                    <span class="badge text-bg-light fw-normal">{{ $schedule->participant_count }} / {{ $schedule->participant_capacity }}</span>
                </div>
                <div class="card-body border-bottom">
                    <form method="GET" action="{{ route('assessment-schedules.participants.index', $schedule) }}" class="row g-2 align-items-end">
                        <div class="col-12 col-md-5">
                            <input type="search" class="form-control form-control-sm" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nomor atau nama asesi">
                        </div>
                        <div class="col-6 col-md-3">
                            <button class="btn btn-sm btn-primary w-100">Cari</button>
                        </div>
                    </form>
                </div>

                @if (! $canAdd)
                    <div class="alert alert-warning small m-3 mb-0">
                        Status jadwal saat ini tidak mengizinkan penambahan peserta. Buka jadwal terlebih dahulu.
                    </div>
                @endif

                <form method="POST" action="{{ route('assessment-schedules.participants.bulk', $schedule) }}">
                    @csrf
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 2rem;"><input type="checkbox" class="form-check-input" id="check-all-ready"></th>
                                    <th>Pendaftaran</th>
                                    <th>Asesi</th>
                                    <th>Skema</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($readyRegistrations as $registration)
                                    <tr>
                                        <td>
                                            <input type="checkbox" class="form-check-input ready-checkbox" name="registration_ids[]" value="{{ $registration->id }}" @disabled(! $canAdd)>
                                        </td>
                                        <td class="font-monospace small">{{ $registration->registration_number }}</td>
                                        <td class="small">
                                            <div class="fw-semibold">{{ $registration->applicant?->name ?? '-' }}</div>
                                            <div class="text-muted">{{ $registration->applicant?->email }}</div>
                                        </td>
                                        <td class="small">{{ $registration->scheme?->name ?? '-' }}</td>
                                        <td class="text-end">
                                            <button type="submit" formaction="{{ route('assessment-schedules.participants.store', $schedule) }}"
                                                    name="registration_id" value="{{ $registration->id }}"
                                                    class="btn btn-sm btn-outline-primary" @disabled(! $canAdd)>
                                                Tambah
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">
                                            Tidak ada pendaftaran terverifikasi yang siap dijadwalkan untuk skema dan Mitra jadwal ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($readyRegistrations->hasPages())
                        <div class="card-body border-top">{{ $readyRegistrations->links() }}</div>
                    @endif

                    @if ($readyRegistrations->isNotEmpty() && $canAdd)
                        <div class="card-footer d-flex justify-content-between align-items-center">
                            <span class="small text-muted">Pilih beberapa pendaftaran untuk ditambahkan sekaligus.</span>
                            <button class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> Tambah Peserta Terpilih</button>
                        </div>
                    @endif
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const all = document.getElementById('check-all-ready');
            if (!all) return;
            all.addEventListener('change', () => {
                document.querySelectorAll('.ready-checkbox:not(:disabled)').forEach((checkbox) => {
                    checkbox.checked = all.checked;
                });
            });
        });
    </script>
@endpush
