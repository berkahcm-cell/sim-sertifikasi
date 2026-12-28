<?php

namespace App\Modules\PublicPortal\Services;

use App\Enums\SchemeStatus;
use App\Models\SystemSetting;
use App\Models\User;
use App\Modules\PublicPortal\Models\PublicPublicationHistory;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Publikasi data internal ke portal publik: skema, jadwal uji, dan sakelar
 * informasi asesmen berlangsung/pendaftaran. Semua perubahan tercatat pada
 * audit log dan riwayat publikasi.
 */
class PublicPublicationService
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function publishScheme(Scheme $scheme, User $actor, Request $request): Scheme
    {
        if ($scheme->status !== SchemeStatus::Active || ! $scheme->is_active) {
            throw ValidationException::withMessages([
                'scheme' => 'Hanya skema aktif yang dapat dipublikasikan ke portal publik.',
            ]);
        }

        $old = $scheme->published_at?->toDateTimeString();
        $scheme->forceFill(['published_at' => now('Asia/Jakarta')])->save();

        $this->audit->record($actor, 'public_portal.scheme.published', $scheme, ['published_at' => $old], ['published_at' => $scheme->published_at?->toDateTimeString()], 'Mempublikasikan skema ke portal publik.', $request);
        $this->history('scheme', $scheme->getKey(), 'published', $old === null ? 'unpublished' : 'published', 'published', 'Skema dipublikasikan.', $actor);

        return $scheme->refresh();
    }

    public function unpublishScheme(Scheme $scheme, User $actor, Request $request): Scheme
    {
        $old = $scheme->published_at?->toDateTimeString();
        $scheme->forceFill(['published_at' => null])->save();

        $this->audit->record($actor, 'public_portal.scheme.unpublished', $scheme, ['published_at' => $old], ['published_at' => null], 'Menarik publikasi skema dari portal publik.', $request);
        $this->history('scheme', $scheme->getKey(), 'unpublished', $old === null ? 'unpublished' : 'published', 'unpublished', 'Publikasi skema ditarik.', $actor);

        return $scheme->refresh();
    }

    /** @param array<string, mixed> $data */
    public function updateSchedulePublication(AssessmentSchedule $schedule, array $data, User $actor, Request $request): AssessmentSchedule
    {
        $oldStatus = $schedule->isPubliclyVisible() ? 'published' : 'private';
        $old = [
            'is_public' => (bool) $schedule->is_public,
            'public_published_at' => $schedule->public_published_at?->toDateTimeString(),
            'show_schedule_number_public' => (bool) $schedule->show_schedule_number_public,
            'show_mitra_public' => (bool) $schedule->show_mitra_public,
            'show_assessor_public' => (bool) $schedule->show_assessor_public,
        ];

        $isPublic = (bool) ($data['is_public'] ?? false);
        $publicPublishedAt = $schedule->public_published_at;

        if ($isPublic) {
            if (! empty($data['public_published_at'])) {
                $publicPublishedAt = Carbon::parse((string) $data['public_published_at'], 'Asia/Jakarta');
            } elseif ($publicPublishedAt === null) {
                $publicPublishedAt = now('Asia/Jakarta');
            }
        } else {
            $publicPublishedAt = null;
        }

        $schedule->forceFill([
            'is_public' => $isPublic,
            'public_published_at' => $publicPublishedAt,
            'show_schedule_number_public' => (bool) ($data['show_schedule_number_public'] ?? false),
            'show_mitra_public' => (bool) ($data['show_mitra_public'] ?? false),
            'show_assessor_public' => (bool) ($data['show_assessor_public'] ?? false),
        ])->save();

        $this->audit->record(
            $actor,
            'public_portal.schedule.updated',
            $schedule,
            $old,
            [
                'is_public' => (bool) $schedule->is_public,
                'public_published_at' => $schedule->public_published_at?->toDateTimeString(),
                'show_schedule_number_public' => (bool) $schedule->show_schedule_number_public,
                'show_mitra_public' => (bool) $schedule->show_mitra_public,
                'show_assessor_public' => (bool) $schedule->show_assessor_public,
            ],
            $isPublic ? 'Memperbarui publikasi jadwal asesmen.' : 'Menjadikan jadwal asesmen privat.',
            $request,
        );

        $this->history(
            'schedule',
            $schedule->getKey(),
            $isPublic ? 'published' : 'unpublished',
            $oldStatus,
            $isPublic ? 'published' : 'private',
            $isPublic ? 'Jadwal dipublikasikan ke portal publik.' : 'Publikasi jadwal ditarik.',
            $actor,
        );

        return $schedule->refresh();
    }

    public function updateSettings(bool $ongoingPublic, bool $registrationEnabled, User $actor, Request $request): void
    {
        $old = [
            'public_portal_ongoing_publication' => $this->settingValue('public_portal_ongoing_publication'),
            'public_portal_registration_enabled' => $this->settingValue('public_portal_registration_enabled'),
        ];

        foreach ([
            'public_portal_ongoing_publication' => $ongoingPublic,
            'public_portal_registration_enabled' => $registrationEnabled,
        ] as $key => $value) {
            SystemSetting::query()->updateOrCreate(
                ['key' => $key],
                [
                    'value' => $value ? '1' : '0',
                    'type' => 'boolean',
                    'group' => 'public_portal',
                    'description' => $key === 'public_portal_ongoing_publication'
                        ? 'Tampilkan informasi uji sedang berlangsung di portal publik.'
                        : 'Izinkan tombol pendaftaran sertifikasi pada portal publik.',
                    'is_public' => true,
                    'updated_by' => $actor->getKey(),
                ],
            );
        }

        $new = [
            'public_portal_ongoing_publication' => $ongoingPublic ? '1' : '0',
            'public_portal_registration_enabled' => $registrationEnabled ? '1' : '0',
        ];

        $this->audit->recordEvent($actor, 'public_portal.settings.updated', 'public_portal_settings', null, $old, $new, 'Memperbarui pengaturan publikasi portal publik.', $request);
        $this->history('settings', null, 'updated', null, null, 'Pengaturan publikasi portal diperbarui.', $actor);
    }

    private function settingValue(string $key): ?string
    {
        try {
            $value = SystemSetting::query()->where('key', $key)->value('value');

            return $value === null ? null : (string) $value;
        } catch (\Throwable) {
            return null;
        }
    }

    private function history(string $type, ?int $id, string $action, ?string $old, ?string $new, string $note, User $actor): void
    {
        PublicPublicationHistory::create([
            'publication_type' => $type,
            'publication_id' => $id,
            'action' => $action,
            'old_status' => $old,
            'new_status' => $new,
            'note' => $note,
            'actor_id' => $actor->getKey(),
            'created_at' => now('Asia/Jakarta'),
        ]);
    }
}
