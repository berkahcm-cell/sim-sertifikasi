@extends('layouts.app')

@section('title', 'Detail Jadwal Asesmen')

@section('page-header')
    <x-page-header :title="$schedule->displayTitle()" :subtitle="'Jadwal '.$schedule->displayNumber().' - '.$schedule->status->label()">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Jadwal Asesmen', 'url' => route('assessment-schedules.index')],
                ['label' => $schedule->displayNumber()],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('assessment-schedules.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
            @if ($canUpdate && $schedule->canBeModified())
                <a href="{{ route('assessment-schedules.edit', $schedule) }}" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i> Ubah</a>
            @endif
            @if ($canManageParticipants)
                <a href="{{ route('assessment-schedules.participants.index', $schedule) }}" class="btn btn-primary"><i class="bi bi-people me-1"></i> Kelola Peserta</a>
            @endif
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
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
                            <div class="text-muted">Judul</div>
                            <div class="fw-semibold">{{ $schedule->displayTitle() }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Skema</div>
                            <div class="fw-semibold">{{ $schedule->scheme?->name ?? $schedule->scheme_name_snapshot ?? '-' }}</div>
                            <div class="text-muted">{{ $schedule->scheme?->code }} &middot; Versi {{ $schedule->schemeVersion?->version ?? $schedule->scheme_version_snapshot ?? '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Mitra / TUK</div>
                            <div class="fw-semibold">{{ $schedule->mitra?->name ?? '-' }}</div>
                            <div class="text-muted">{{ $schedule->tuk?->name ?? $schedule->tuk_name_snapshot ?? '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Tanggal</div>
                            <div class="fw-semibold">{{ $schedule->assessment_date?->format('d-m-Y') ?? '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Waktu</div>
                            <div class="fw-semibold">{{ substr((string) $schedule->start_time, 0, 5) }} - {{ substr((string) $schedule->end_time, 0, 5) }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Batas Pendaftaran</div>
                            <div class="fw-semibold">{{ $schedule->registration_deadline?->format('d-m-Y') ?? '-' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Kapasitas</div>
                            <div class="fw-semibold">{{ $schedule->participant_count }} / {{ $schedule->participant_capacity }} peserta</div>
                            <div class="progress mt-1" style="height: 6px;">
                                <div class="progress-bar" style="width: {{ $schedule->participant_capacity > 0 ? min(100, ($schedule->participant_count / $schedule->participant_capacity) * 100) : 0 }}%"></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Lokasi</div>
                            <div class="fw-semibold">{{ $schedule->location_name ?: '-' }}</div>
                            <div class="text-muted">{{ $schedule->room_name ? 'Ruang '.$schedule->room_name : '' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted">Alamat TUK</div>
                            <div class="fw-semibold">{{ $schedule->address_snapshot ?: ($schedule->tuk?->address ?? '-') }}</div>
                        </div>
                        <div class="col-12">
                            <div class="text-muted">Catatan</div>
                            <div>{{ $schedule->notes ?: '-' }}</div>
                        </div>
                    </div>

                    @if ($schedule->rescheduled_from_id)
                        <div class="alert alert-warning small mt-3 mb-0">
                            Jadwal ini merupakan hasil penjadwalan ulang dari
                            <a href="{{ route('assessment-schedules.show', $schedule->rescheduled_from_id) }}">jadwal sebelumnya</a>.
                            Alasan: {{ $schedule->reschedule_reason ?: '-' }}
                        </div>
                    @endif

                    @if ($schedule->status === \App\Enums\ScheduleStatus::Cancelled)
                        <div class="alert alert-danger small mt-3 mb-0">
                            <strong>Jadwal dibatalkan {{ $schedule->cancelled_at?->format('d-m-Y H:i') ?? '' }}.</strong>
                            <div>Alasan: {{ $schedule->cancellation_reason ?: '-' }}</div>
                        </div>
                    @endif
                </div>
            </div>

            <div class="card sim-card mt-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Peserta</span>
                    <span class="badge text-bg-light fw-normal">{{ $participants->count() }} peserta</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Pendaftaran</th>
                                <th>Asesi</th>
                                <th>Status</th>
                                <th>Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($participants as $participant)
                                <tr>
                                    <td class="font-monospace small">{{ $participant->registration?->registration_number ?? '-' }}</td>
                                    <td class="small">{{ $participant->registration?->applicant?->name ?? '-' }}</td>
                                    <td><x-schedule-participant-status :status="$participant->status" /></td>
                                    <td class="small text-muted">
                                        {{ $participant->notes ?: '-' }}
                                        @if ($participant->cancellation_reason)
                                            <div class="text-danger">Batal: {{ $participant->cancellation_reason }}</div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">Belum ada peserta pada jadwal ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card sim-card mt-3">
                <div class="card-header">Riwayat Perubahan</div>
                <div class="card-body">
                    <div class="list-group list-group-flush">
                        @forelse ($histories as $history)
                            <div class="list-group-item px-0">
                                <div class="d-flex justify-content-between gap-2">
                                    <div class="fw-semibold small">{{ $history->actionLabel() }}</div>
                                    <div class="text-muted small text-nowrap">{{ $history->acted_at?->format('d-m-Y H:i') }}</div>
                                </div>
                                <div class="small">{{ $history->notes ?: '-' }}</div>
                                <div class="small text-muted">Oleh {{ $history->actor?->name ?? 'Sistem' }}</div>
                            </div>
                        @empty
                            <div class="text-muted small">Belum ada riwayat perubahan.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card sim-card">
                <div class="card-header">Tindakan Jadwal</div>
                <div class="card-body d-grid gap-2">
                    @if ($canPublish && in_array($schedule->status, [\App\Enums\ScheduleStatus::Draft, \App\Enums\ScheduleStatus::Unscheduled], true))
                        <form method="POST" action="{{ route('assessment-schedules.publish', $schedule) }}">
                            @csrf
                            <button class="btn btn-success w-100"><i class="bi bi-unlock me-1"></i> Buka Pendaftaran Peserta</button>
                        </form>
                    @endif

                    @if ($canConfirm && in_array($schedule->status, [\App\Enums\ScheduleStatus::Open, \App\Enums\ScheduleStatus::Full, \App\Enums\ScheduleStatus::Scheduled], true))
                        <form method="POST" action="{{ route('assessment-schedules.confirm', $schedule) }}">
                            @csrf
                            <button class="btn btn-primary w-100"><i class="bi bi-check2-circle me-1"></i> Konfirmasi Jadwal</button>
                        </form>
                    @endif

                    @if ($canConfirm && in_array($schedule->status, [\App\Enums\ScheduleStatus::Confirmed, \App\Enums\ScheduleStatus::Scheduled], true))
                        <form method="POST" action="{{ route('assessment-schedules.start', $schedule) }}">
                            @csrf
                            <button class="btn btn-outline-primary w-100"><i class="bi bi-play-circle me-1"></i> Tandai Berlangsung</button>
                        </form>
                    @endif

                    @if ($canConfirm && in_array($schedule->status, [\App\Enums\ScheduleStatus::Confirmed, \App\Enums\ScheduleStatus::InProgress, \App\Enums\ScheduleStatus::Scheduled], true))
                        <form method="POST" action="{{ route('assessment-schedules.complete', $schedule) }}">
                            @csrf
                            <button class="btn btn-outline-success w-100"><i class="bi bi-check2-all me-1"></i> Tandai Selesai</button>
                        </form>
                    @endif

                    @if ($canCancel && $schedule->canBeCancelled())
                        <button class="btn btn-outline-danger w-100" data-bs-toggle="collapse" data-bs-target="#cancel-schedule">
                            <i class="bi bi-x-octagon me-1"></i> Batalkan Jadwal
                        </button>
                    @endif

                    @if ($canReschedule && $schedule->canBeRescheduled())
                        <button class="btn btn-outline-warning w-100" data-bs-toggle="collapse" data-bs-target="#reschedule-schedule">
                            <i class="bi bi-arrow-repeat me-1"></i> Jadwalkan Ulang
                        </button>
                    @endif

                    @if ($canUpdate && $schedule->status === \App\Enums\ScheduleStatus::Draft && $participants->isEmpty())
                        <form method="POST" action="{{ route('assessment-schedules.destroy', $schedule) }}" onsubmit="return confirm('Hapus jadwal draf ini?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-link text-danger w-100">Hapus Jadwal Draf</button>
                        </form>
                    @endif
                </div>
            </div>

            @if ($canPublishPublic ?? false)
                <div class="card sim-card mt-3">
                    <div class="card-header">Publikasi Portal Publik</div>
                    <div class="card-body">
                        <p class="small text-muted mb-2">Jadwal hanya tampil di portal publik bila opsi publikasi aktif dan waktu publikasi sudah tercapai.</p>
                        <form method="POST" action="{{ route('assessment-schedules.publication.update', $schedule) }}">
                            @csrf
                            <div class="form-check form-switch mb-2">
                                <input type="hidden" name="is_public" value="0">
                                <input class="form-check-input" type="checkbox" role="switch" id="is_public" name="is_public" value="1" @checked(old('is_public', $schedule->is_public))>
                                <label class="form-check-label small fw-semibold" for="is_public">Tampilkan di portal publik</label>
                            </div>
                            <div class="mb-2">
                                <label for="public_published_at" class="form-label small fw-semibold">Waktu publikasi (opsional)</label>
                                <input type="datetime-local" class="form-control form-control-sm" id="public_published_at" name="public_published_at"
                                       value="{{ old('public_published_at', $schedule->public_published_at?->format('Y-m-d\TH:i')) }}">
                                <div class="form-text">Kosongkan untuk publikasi langsung saat disimpan.</div>
                            </div>
                            <div class="form-check mb-1">
                                <input type="hidden" name="show_schedule_number_public" value="0">
                                <input class="form-check-input" type="checkbox" id="show_schedule_number_public" name="show_schedule_number_public" value="1" @checked(old('show_schedule_number_public', $schedule->show_schedule_number_public))>
                                <label class="form-check-label small" for="show_schedule_number_public">Tampilkan nomor jadwal</label>
                            </div>
                            <div class="form-check mb-1">
                                <input type="hidden" name="show_mitra_public" value="0">
                                <input class="form-check-input" type="checkbox" id="show_mitra_public" name="show_mitra_public" value="1" @checked(old('show_mitra_public', $schedule->show_mitra_public))>
                                <label class="form-check-label small" for="show_mitra_public">Tampilkan nama Mitra</label>
                            </div>
                            <div class="form-check mb-3">
                                <input type="hidden" name="show_assessor_public" value="0">
                                <input class="form-check-input" type="checkbox" id="show_assessor_public" name="show_assessor_public" value="1" @checked(old('show_assessor_public', $schedule->show_assessor_public))>
                                <label class="form-check-label small" for="show_assessor_public">Tampilkan nama Asesor di halaman uji berlangsung</label>
                            </div>
                            <button class="btn btn-outline-primary w-100 btn-sm"><i class="bi bi-broadcast me-1"></i> Simpan Publikasi</button>
                        </form>
                    </div>
                </div>
            @endif

            @if ($canCancel && $schedule->canBeCancelled())
                <div class="collapse" id="cancel-schedule">
                    <div class="card sim-card mt-3 border-danger">
                        <div class="card-header text-danger">Batalkan Jadwal</div>
                        <div class="card-body">
                            <form method="POST" action="{{ route('assessment-schedules.cancel', $schedule) }}">
                                @csrf
                                <label for="cancel-reason" class="form-label small fw-semibold">Alasan pembatalan <span class="text-danger">*</span></label>
                                <textarea class="form-control @error('reason') is-invalid @enderror" id="cancel-reason" name="reason" rows="3" required>{{ old('reason') }}</textarea>
                                @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <button class="btn btn-danger w-100 mt-2">Simpan Pembatalan</button>
                            </form>
                        </div>
                    </div>
                </div>
            @endif

            @if ($canReschedule && $schedule->canBeRescheduled())
                <div class="collapse" id="reschedule-schedule">
                    <div class="card sim-card mt-3 border-warning">
                        <div class="card-header text-warning-emphasis">Jadwalkan Ulang</div>
                        <div class="card-body">
                            <p class="small text-muted">Jadwal lama tetap tersimpan sebagai riwayat. Peserta aktif dipindahkan otomatis ke jadwal baru.</p>
                            <form method="POST" action="{{ route('assessment-schedules.reschedule', $schedule) }}" class="row g-2">
                                @csrf
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Tanggal Baru</label>
                                    <input type="date" class="form-control form-control-sm" name="assessment_date"
                                           value="{{ old('assessment_date', $schedule->assessment_date?->toDateString()) }}" min="{{ now()->toDateString() }}" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Mulai</label>
                                    <input type="time" class="form-control form-control-sm" name="start_time"
                                           value="{{ old('start_time', substr((string) $schedule->start_time, 0, 5)) }}" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Selesai</label>
                                    <input type="time" class="form-control form-control-sm" name="end_time"
                                           value="{{ old('end_time', substr((string) $schedule->end_time, 0, 5)) }}" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Kapasitas</label>
                                    <input type="number" class="form-control form-control-sm" name="participant_capacity"
                                           value="{{ old('participant_capacity', $schedule->participant_capacity) }}" min="1" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Lokasi</label>
                                    <input type="text" class="form-control form-control-sm" name="location_name" value="{{ old('location_name', $schedule->location_name) }}">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Ruang</label>
                                    <input type="text" class="form-control form-control-sm" name="room_name" value="{{ old('room_name', $schedule->room_name) }}">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Alasan <span class="text-danger">*</span></label>
                                    <textarea class="form-control form-control-sm" name="reason" rows="2" required>{{ old('reason') }}</textarea>
                                </div>
                                <div class="col-12">
                                    <button class="btn btn-warning w-100 btn-sm">Simpan Penjadwalan Ulang</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endif

            <div class="card sim-card mt-3">
                <div class="card-header">Jejak Sistem</div>
                <div class="card-body small">
                    <div class="d-flex justify-content-between"><span class="text-muted">Dibuat</span><span>{{ $schedule->created_at?->format('d-m-Y H:i') ?? '-' }}</span></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Dibuat oleh</span><span>{{ $schedule->creator?->name ?? '-' }}</span></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Diperbarui</span><span>{{ $schedule->updated_at?->format('d-m-Y H:i') ?? '-' }}</span></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Dibuka</span><span>{{ $schedule->published_at?->format('d-m-Y H:i') ?? '-' }}</span></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Dikonfirmasi</span><span>{{ $schedule->confirmed_at?->format('d-m-Y H:i') ?? '-' }}</span></div>
                </div>
            </div>
        </div>
    </div>
@endsection
