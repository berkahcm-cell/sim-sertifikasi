<?php

namespace App\Modules\AssessmentScheduling\Services;

use App\Enums\Apl02Status;
use App\Enums\FormStatus;
use App\Enums\MitraStatus;
use App\Enums\RegistrationStatus;
use App\Enums\ScheduleApplicantStatus;
use App\Enums\ScheduleStatus;
use App\Enums\TukStatus;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\Scheduling\Models\ScheduleApplicant;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Deteksi benturan dan kelayakan jadwal asesmen.
 *
 * Semua pemeriksaan dijalankan di backend dan tidak bergantung pada validasi
 * JavaScript. Benturan TUK memakai aturan interval:
 * start_a < end_b DAN end_a > start_b.
 */
class ScheduleConflictDetectionService
{
    /**
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    public function validateScheduleWindow(array $data, ?AssessmentSchedule $ignore = null): array
    {
        $errors = [];

        $date = $this->dateValue($data['assessment_date'] ?? null);
        $start = $this->timeValue($data['start_time'] ?? null);
        $end = $this->timeValue($data['end_time'] ?? null);
        $deadline = $this->dateValue($data['registration_deadline'] ?? null);

        if (! $date) {
            $errors[] = 'Tanggal asesmen wajib diisi.';

            return $errors;
        }

        if ($date->isBefore(CarbonImmutable::today())) {
            $errors[] = 'Tanggal asesmen tidak boleh berada di masa lalu.';
        }

        if (! $start || ! $end) {
            $errors[] = 'Waktu mulai dan waktu selesai wajib diisi.';

            return $errors;
        }

        if ($this->minutes($end) <= $this->minutes($start)) {
            $errors[] = 'Waktu selesai harus lebih besar daripada waktu mulai.';
        }

        if ($deadline && $deadline->isAfter($date)) {
            $errors[] = 'Batas pendaftaran tidak boleh melewati tanggal asesmen.';
        }

        $capacity = (int) ($data['participant_capacity'] ?? 0);

        if ($capacity < 1) {
            $errors[] = 'Kapasitas peserta harus berupa angka positif.';
        }

        $scheme = isset($data['scheme_id']) ? Scheme::query()->find($data['scheme_id']) : null;

        if (! $scheme || ! $scheme->isPublished()) {
            $errors[] = 'Skema sertifikasi tidak aktif, belum terpublikasi, atau kedaluwarsa.';
        }

        $mitraId = isset($data['mitra_id']) ? (int) $data['mitra_id'] : null;
        $tuk = isset($data['tuk_id']) ? Tuk::query()->find($data['tuk_id']) : null;

        if (! $tuk) {
            $errors[] = 'TUK pelaksanaan tidak ditemukan.';
        } else {
            if ($tuk->status !== TukStatus::Active || ! $tuk->is_active) {
                $errors[] = 'TUK pelaksanaan tidak aktif atau tidak operasional.';
            }

            if ($mitraId !== null && (int) $tuk->mitra_id !== $mitraId) {
                $errors[] = 'TUK yang dipilih bukan milik Mitra yang dipilih.';
            }

            if ($tuk->mitra && ($tuk->mitra->status !== MitraStatus::Active || ! $tuk->mitra->is_active)) {
                $errors[] = 'Mitra pemilik TUK tidak aktif.';
            }
        }

        if ($mitraId !== null) {
            $mitra = Mitra::query()->find($mitraId);

            if (! $mitra || $mitra->status !== MitraStatus::Active || ! $mitra->is_active) {
                $errors[] = 'Mitra pelaksanaan tidak aktif.';
            }
        }

        if ($errors === [] && $this->minutes($end) > $this->minutes($start)) {
            $conflicts = $this->tukConflicts($tuk, $date->toDateString(), $start, $end, $ignore);

            if ($conflicts->isNotEmpty()) {
                $numbers = $conflicts->pluck('schedule_number')->filter()->implode(', ');
                $errors[] = 'TUK sudah memiliki jadwal aktif pada rentang waktu tersebut'.($numbers !== '' ? ' ('.$numbers.')' : '').'.';
            }
        }

        return $errors;
    }

    /**
     * @return Collection<int, AssessmentSchedule>
     */
    public function tukConflicts(
        ?Tuk $tuk,
        string $date,
        string $start,
        string $end,
        ?AssessmentSchedule $ignore = null,
    ) {
        if (! $tuk) {
            return collect();
        }

        return AssessmentSchedule::query()
            ->where('tuk_id', $tuk->getKey())
            ->whereDate('assessment_date', $date)
            ->whereIn('status', ScheduleStatus::activeValues())
            ->when($ignore, fn ($query) => $query->whereKeyNot($ignore->getKey()))
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start)
            ->orderBy('start_time')
            ->get();
    }

    /**
     * @return list<string>
     */
    public function validateParticipant(
        Registration $registration,
        AssessmentSchedule $schedule,
        ?ScheduleApplicant $ignoreExisting = null,
    ): array {
        $errors = [];

        $registration->loadMissing(['applicant', 'scheme', 'mitra', 'tuk', 'apl01Form', 'apl02Form']);

        if ($registration->status !== RegistrationStatus::Verified) {
            $errors[] = 'Pendaftaran belum terverifikasi administrasi.';
        }

        if ((int) $registration->scheme_id !== (int) $schedule->scheme_id) {
            $errors[] = 'Skema pendaftaran berbeda dengan skema jadwal.';
        }

        if ($schedule->mitra_id && (int) $registration->mitra_id !== (int) $schedule->mitra_id) {
            $errors[] = 'Mitra pendaftaran berbeda dengan Mitra jadwal.';
        }

        if ($schedule->tuk_id && (int) $registration->tuk_id !== (int) $schedule->tuk_id) {
            $errors[] = 'TUK pendaftaran berbeda dengan TUK jadwal.';
        }

        if (! $registration->apl01Form || $registration->apl01Form->status !== FormStatus::Verified) {
            $errors[] = 'APL-01 belum terverifikasi.';
        }

        if (! $registration->apl02Form || $registration->apl02Form->status !== Apl02Status::Accepted) {
            $errors[] = 'APL-02 belum diterima secara administratif.';
        }

        if ($registration->mitra && ($registration->mitra->status !== MitraStatus::Active || ! $registration->mitra->is_active)) {
            $errors[] = 'Mitra pendaftaran tidak aktif.';
        }

        if ($registration->tuk && ($registration->tuk->status !== TukStatus::Active || ! $registration->tuk->is_active)) {
            $errors[] = 'TUK pendaftaran tidak aktif.';
        }

        $existing = ScheduleApplicant::query()
            ->where('registration_id', $registration->getKey())
            ->whereIn('status', ScheduleApplicantStatus::occupyingValues())
            ->whereHas('schedule', fn ($query) => $query->whereIn('status', ScheduleStatus::activeValues()))
            ->when($ignoreExisting, fn ($query) => $query->whereKeyNot($ignoreExisting->getKey()))
            ->first();

        if ($existing) {
            if ((int) $existing->assessment_schedule_id === (int) $schedule->getKey()) {
                $errors[] = 'Peserta sudah terdaftar pada jadwal ini.';
            } else {
                $errors[] = 'Peserta sudah memiliki jadwal asesmen aktif lain.';
            }
        }

        if (! $schedule->status->allowsParticipantChanges()) {
            $errors[] = 'Status jadwal tidak mengizinkan penambahan peserta.';
        }

        return $errors;
    }

    public function timeOverlaps(string $startA, string $endA, string $startB, string $endB): bool
    {
        return $this->minutes($startA) < $this->minutes($endB)
            && $this->minutes($endA) > $this->minutes($startB);
    }

    private function dateValue(mixed $value): ?CarbonImmutable
    {
        if (! $value) {
            return null;
        }

        try {
            return CarbonImmutable::parse((string) $value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    private function timeValue(mixed $value): ?string
    {
        if (! $value) {
            return null;
        }

        $value = (string) $value;

        return strlen($value) === 5 ? $value.':00' : $value;
    }

    private function minutes(string $time): int
    {
        [$hour, $minute] = array_pad(explode(':', $time), 2, '0');

        return ((int) $hour * 60) + (int) $minute;
    }
}
