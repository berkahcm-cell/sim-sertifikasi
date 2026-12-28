<?php

namespace Tests\Feature\PublicPortal;

use App\Enums\CertificationFeeStatus;
use App\Enums\CompetencyUnitStatus;
use App\Enums\ScheduleStatus;
use App\Enums\SchemeStatus;
use App\Models\SystemSetting;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Payments\Models\CertificationFee;
use App\Modules\PublicPortal\Models\PublicAnnouncement;
use App\Modules\PublicPortal\Models\PublicBanner;
use App\Modules\PublicPortal\Models\PublicFaq;
use App\Modules\PublicPortal\Models\PublicGuide;
use App\Modules\PublicPortal\Services\PublicPortalIdentityService;
use App\Modules\Registration\Models\Apl01Requirement;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\Scheduling\Models\ScheduleApplicant;
use App\Modules\Scheduling\Models\ScheduleAssessor;
use App\Modules\SchemeManagement\Models\CompetencyElement;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\SchemeManagement\Models\PerformanceCriterion;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PublicPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_home_uses_real_counts_identity_logo_and_hides_private_data(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-15 10:00:00', 'Asia/Jakarta'));

        $this->setSetting('app_name', 'Portal Uji Komsindo');
        $this->setSetting('lsp_name', 'LSP Uji Komsindo');
        $this->setSetting('lsp_address', 'Jl. Pengujian No. 21');
        $this->setSetting('lsp_logo_path', 'application-settings/logo.png');

        $publishedA = $this->publishedScheme(['name' => 'Skema Publik Satu Unik']);
        $publishedB = $this->publishedScheme(['name' => 'Skema Publik Dua Unik']);
        $this->publishedScheme(['name' => 'Skema Kedaluwarsa Tersembunyi', 'effective_until' => now()->subDay()->toDateString()]);
        Scheme::factory()->draft()->create(['name' => 'Skema Draft Tersembunyi']);

        $publicSchedule = $this->publicSchedule($publishedA, [
            'title' => 'Jadwal Publik Mendatang Unik',
            'status' => ScheduleStatus::Scheduled,
            'assessment_date' => '2026-06-20',
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
        ]);
        $this->publicSchedule($publishedB, [
            'status' => ScheduleStatus::Scheduled,
            'assessment_date' => '2026-06-21',
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
        ]);
        $privateSchedule = AssessmentSchedule::factory()->create([
            'scheme_id' => $publishedA->id,
            'title' => 'Jadwal Privat Tersembunyi',
            'status' => ScheduleStatus::Draft,
            'is_public' => false,
            'public_published_at' => null,
        ]);

        // Satu jadwal hari ini yang sedang berlangsung.
        $this->publicSchedule($publishedA, [
            'status' => ScheduleStatus::Confirmed,
            'assessment_date' => '2026-06-15',
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
        ]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('Portal Uji Komsindo');
        $response->assertSee('LSP Uji Komsindo');
        $response->assertSee('Jl. Pengujian No. 21');
        $response->assertSee('Skema Publik Satu Unik');
        $response->assertSee('Jadwal Publik Mendatang Unik');
        $response->assertDontSee('Skema Draft Tersembunyi');
        $response->assertDontSee('Skema Kedaluwarsa Tersembunyi');
        $response->assertDontSee('Jadwal Privat Tersembunyi');

        $response->assertViewHas('stats', function (array $stats): bool {
            return $stats['active_schemes'] === 2
                && $stats['published_schedules'] === 3
                && $stats['ongoing_assessments'] === 1;
        });

        $identity = app(PublicPortalIdentityService::class)->identity();
        $this->assertSame('LSP Uji Komsindo', $identity['lsp_name']);
        $this->assertSame('Portal Uji Komsindo', $identity['app_name']);

        if (Route::has('app.logo') && $identity['logo_url']) {
            $response->assertSee($identity['logo_url'], false);
        }

        $this->assertNotNull($publicSchedule->fresh());
        $this->assertFalse($privateSchedule->fresh()->isPubliclyVisible());
    }

    public function test_home_only_shows_active_announcements_and_banners(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-15 10:00:00', 'Asia/Jakarta'));

        PublicBanner::create([
            'title' => 'Banner Aktif Unik',
            'status' => 'published',
            'published_at' => now()->subHour(),
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
        ]);
        PublicBanner::create([
            'title' => 'Banner Draft Unik',
            'status' => 'draft',
        ]);
        PublicBanner::create([
            'title' => 'Banner Kedaluwarsa Unik',
            'status' => 'published',
            'published_at' => now()->subDays(2),
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->subDay(),
        ]);
        PublicBanner::create([
            'title' => 'Banner Terjadwal Unik',
            'status' => 'published',
            'published_at' => now()->addHour(),
        ]);

        PublicAnnouncement::create([
            'title' => 'Pengumuman Aktif Unik',
            'slug' => 'pengumuman-aktif-unik',
            'body' => '<p>Isi pengumuman aktif.</p>',
            'status' => 'published',
            'published_at' => now()->subHour(),
            'expires_at' => now()->addDay(),
        ]);
        PublicAnnouncement::create([
            'title' => 'Pengumuman Draft Unik',
            'slug' => 'pengumuman-draft-unik',
            'body' => '<p>Draft.</p>',
            'status' => 'draft',
        ]);
        PublicAnnouncement::create([
            'title' => 'Pengumuman Kedaluwarsa Unik',
            'slug' => 'pengumuman-kedaluwarsa-unik',
            'body' => '<p>Kedaluwarsa.</p>',
            'status' => 'published',
            'published_at' => now()->subDays(2),
            'expires_at' => now()->subDay(),
        ]);
        PublicAnnouncement::create([
            'title' => 'Pengumuman Terjadwal Unik',
            'slug' => 'pengumuman-terjadwal-unik',
            'body' => '<p>Terjadwal.</p>',
            'status' => 'published',
            'published_at' => now()->addHour(),
        ]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('Banner Aktif Unik');
        $response->assertSee('Pengumuman Aktif Unik');
        foreach ([
            'Banner Draft Unik',
            'Banner Kedaluwarsa Unik',
            'Banner Terjadwal Unik',
            'Pengumuman Draft Unik',
            'Pengumuman Kedaluwarsa Unik',
            'Pengumuman Terjadwal Unik',
        ] as $hidden) {
            $response->assertDontSee($hidden);
        }

        $this->get(route('public.announcements.show', 'pengumuman-aktif-unik'))->assertOk();
        $this->get(route('public.announcements.show', 'pengumuman-terjadwal-unik'))->assertNotFound();
        $this->get(route('public.announcements.show', 'pengumuman-kedaluwarsa-unik'))->assertNotFound();
        $this->get(route('public.announcements.show', 'pengumuman-draft-unik'))->assertNotFound();
    }

    public function test_scheme_index_only_lists_eligible_schemes_with_search_category_and_pagination(): void
    {
        $alpha = $this->publishedScheme(['name' => 'Skema Alpha Unik', 'code' => 'ALPHA-001', 'type' => 'okupasi']);
        $this->publishedScheme(['name' => 'Skema Beta Unik', 'code' => 'BETA-002', 'type' => 'klaster']);
        $this->publishedScheme(['name' => 'Skema Kedaluwarsa Unik', 'effective_until' => now()->subDay()->toDateString()]);
        $this->publishedScheme(['name' => 'Skema Tanpa Publikasi Unik', 'published_at' => null]);
        Scheme::factory()->draft()->create(['name' => 'Skema Draft Unik']);

        $this->get(route('public.schemes.index'))
            ->assertOk()
            ->assertSee('Skema Alpha Unik')
            ->assertSee('Skema Beta Unik')
            ->assertDontSee('Skema Kedaluwarsa Unik')
            ->assertDontSee('Skema Tanpa Publikasi Unik')
            ->assertDontSee('Skema Draft Unik');

        $this->get(route('public.schemes.index', ['search' => 'ALPHA-001']))
            ->assertOk()
            ->assertSee('Skema Alpha Unik')
            ->assertDontSee('Skema Beta Unik');

        $this->get(route('public.schemes.index', ['type' => 'klaster']))
            ->assertOk()
            ->assertSee('Skema Beta Unik')
            ->assertDontSee('Skema Alpha Unik');

        $this->get(route('public.schemes.index', ['search' => 'tidak-ada-hasil-xyz']))
            ->assertOk()
            ->assertSee('Skema tidak ditemukan');

        for ($i = 1; $i <= 10; $i++) {
            $this->publishedScheme(['name' => sprintf('Skema Halaman %02d', $i), 'code' => sprintf('PAGE-%03d', $i)]);
        }

        $pageOne = $this->get(route('public.schemes.index'));
        $pageOne->assertOk();
        $pageOne->assertViewHas('schemes', function ($schemes): bool {
            return $schemes->total() === 12 && $schemes->count() === 9;
        });

        $pageTwo = $this->get(route('public.schemes.index', ['page' => 2]));
        $pageTwo->assertOk();
        $pageTwo->assertViewHas('schemes', fn ($schemes): bool => $schemes->total() === 12 && $schemes->count() === 3);
        $this->assertNotNull($alpha);
    }

    public function test_scheme_detail_shows_public_curriculum_fees_and_requirements_only(): void
    {
        $scheme = $this->publishedScheme(['name' => 'Skema Detail Publik', 'description' => 'Deskripsi publik skema.']);

        $unit = CompetencyUnit::factory()->create(['scheme_id' => $scheme->id, 'title' => 'Unit Publik Aktif', 'status' => CompetencyUnitStatus::Active]);
        $element = CompetencyElement::factory()->create(['competency_unit_id' => $unit->id, 'title' => 'Elemen Publik']);
        PerformanceCriterion::factory()->create(['competency_element_id' => $element->id, 'description' => 'KUK Publik Terlihat']);
        $inactiveUnit = CompetencyUnit::factory()->inactive()->create(['scheme_id' => $scheme->id, 'title' => 'Unit Tersembunyi']);

        Apl01Requirement::factory()->create(['scheme_id' => $scheme->id, 'name' => 'Dokumen KTP Publik', 'is_active' => true]);
        Apl01Requirement::factory()->create(['scheme_id' => $scheme->id, 'name' => 'Dokumen Internal Tersembunyi', 'is_active' => false]);

        CertificationFee::factory()->create([
            'scheme_id' => $scheme->id,
            'fee_name' => 'Biaya Publik Terlihat',
            'amount' => 123456,
            'status' => CertificationFeeStatus::Active,
            'is_public' => true,
        ]);
        CertificationFee::factory()->create([
            'scheme_id' => $scheme->id,
            'fee_name' => 'Biaya Privat Tersembunyi',
            'amount' => 999999,
            'status' => CertificationFeeStatus::Active,
            'is_public' => false,
        ]);
        CertificationFee::factory()->inactive()->create([
            'scheme_id' => $scheme->id,
            'fee_name' => 'Biaya Nonaktif Tersembunyi',
            'amount' => 777777,
            'is_public' => true,
        ]);

        $publicMitra = Mitra::factory()->create(['name' => 'Mitra Publik Tampil']);
        $publicTuk = Tuk::factory()->create(['mitra_id' => $publicMitra->id, 'name' => 'TUK Publik Tampil']);
        $hiddenMitra = Mitra::factory()->create(['name' => 'Mitra Privat Tersembunyi']);
        $hiddenTuk = Tuk::factory()->create(['mitra_id' => $hiddenMitra->id, 'name' => 'TUK Privat Tersembunyi']);

        AssessmentSchedule::factory()->create([
            'scheme_id' => $scheme->id,
            'tuk_id' => $publicTuk->id,
            'mitra_id' => $publicMitra->id,
            'title' => 'Jadwal Publik Detail',
            'assessment_date' => now()->addDays(5)->toDateString(),
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
            'status' => ScheduleStatus::Open,
            'registration_deadline' => now()->addDays(3)->toDateString(),
            'is_public' => true,
            'public_published_at' => now()->subDay(),
            'show_schedule_number_public' => false,
            'show_mitra_public' => true,
        ]);

        AssessmentSchedule::factory()->create([
            'scheme_id' => $scheme->id,
            'tuk_id' => $hiddenTuk->id,
            'mitra_id' => $hiddenMitra->id,
            'title' => 'Jadwal Privat Detail',
            'assessment_date' => now()->addDays(6)->toDateString(),
            'status' => ScheduleStatus::Open,
            'is_public' => false,
            'public_published_at' => null,
            'show_mitra_public' => true,
        ]);

        $response = $this->get(route('public.schemes.show', $scheme));
        $response->assertOk();
        $response->assertSee('Skema Detail Publik');
        $response->assertSee('Unit Publik Aktif');
        $response->assertSee('Elemen Publik');
        $response->assertSee('KUK Publik Terlihat');
        $response->assertSee('Dokumen KTP Publik');
        $response->assertSee('Biaya Publik Terlihat');
        $response->assertSee('123.456');
        $response->assertSee('TUK Publik Tampil');
        $response->assertSee('Mitra Publik Tampil');
        $response->assertSee(route('register.asesi.form'), false);
        $response->assertDontSee('Unit Tersembunyi');
        $response->assertDontSee('Dokumen Internal Tersembunyi');
        $response->assertDontSee('Biaya Privat Tersembunyi');
        $response->assertDontSee('Biaya Nonaktif Tersembunyi');
        $response->assertDontSee('TUK Privat Tersembunyi');
        $response->assertDontSee('Mitra Privat Tersembunyi');
        $response->assertDontSee('Jadwal Privat Detail');

        // Pendaftaran publik dinonaktifkan lewat pengaturan portal.
        $this->setSetting('public_portal_registration_enabled', '0');
        $this->get(route('public.schemes.show', $scheme))
            ->assertOk()
            ->assertDontSee(route('register.asesi.form'), false);

        $draft = Scheme::factory()->draft()->create(['name' => 'Skema Draft Detail']);
        $this->get(route('public.schemes.show', $draft))->assertNotFound();
        $this->assertNotNull($inactiveUnit);
    }

    public function test_schedule_index_calendar_statuses_and_filters(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-15 10:00:00', 'Asia/Jakarta'));

        $schemeA = $this->publishedScheme(['name' => 'Skema Filter A']);
        $schemeB = $this->publishedScheme(['name' => 'Skema Filter B']);
        $tukA = Tuk::factory()->create(['name' => 'TUK Filter A']);
        $tukB = Tuk::factory()->create(['name' => 'TUK Filter B']);

        $open = $this->publicSchedule($schemeA, [
            'tuk_id' => $tukA->id,
            'status' => ScheduleStatus::Open,
            'assessment_date' => '2026-06-20',
            'registration_deadline' => '2026-06-18',
            'participant_capacity' => 10,
            'participant_count' => 0,
        ]);
        $full = $this->publicSchedule($schemeA, [
            'tuk_id' => $tukA->id,
            'status' => ScheduleStatus::Full,
            'assessment_date' => '2026-06-22',
            'registration_deadline' => '2026-06-18',
        ]);
        $closed = $this->publicSchedule($schemeB, [
            'tuk_id' => $tukB->id,
            'status' => ScheduleStatus::Completed,
            'assessment_date' => '2026-06-23',
            'registration_deadline' => '2026-06-20',
        ]);
        $scheduled = $this->publicSchedule($schemeA, [
            'tuk_id' => $tukA->id,
            'status' => ScheduleStatus::Confirmed,
            'assessment_date' => '2026-06-24',
            'registration_deadline' => '2026-06-20',
        ]);
        $cancelled = $this->publicSchedule($schemeA, [
            'tuk_id' => $tukA->id,
            'status' => ScheduleStatus::Cancelled,
            'assessment_date' => '2026-06-25',
            'registration_deadline' => '2026-06-20',
        ]);
        $draftPublic = $this->publicSchedule($schemeB, [
            'tuk_id' => $tukB->id,
            'status' => ScheduleStatus::Draft,
            'assessment_date' => '2026-06-26',
            'registration_deadline' => '2026-06-20',
        ]);

        $response = $this->get(route('public.schedules.index', ['month' => '2026-06']));
        $response->assertOk();
        $response->assertViewHas('calendar', function (array $calendar): bool {
            return $calendar['month'] === '2026-06'
                && count($calendar['weeks']) === 6
                && $calendar['totalEvents'] === 6;
        });
        $response->assertViewHas('schedules', function ($schedules) use ($open, $full, $closed, $scheduled, $cancelled, $draftPublic): bool {
            $statuses = collect($schedules->items())->pluck('status', 'id')->all();

            return ($statuses[$open->id] ?? null) === 'Pendaftaran dibuka'
                && ($statuses[$full->id] ?? null) === 'Kuota penuh'
                && ($statuses[$closed->id] ?? null) === 'Pendaftaran ditutup'
                && ($statuses[$scheduled->id] ?? null) === 'Dijadwalkan'
                && ($statuses[$cancelled->id] ?? null) === 'Dibatalkan'
                && ($statuses[$draftPublic->id] ?? null) === 'Akan dibuka';
        });

        $filtered = $this->get(route('public.schedules.index', [
            'scheme_id' => $schemeB->id,
            'tuk_id' => $tukB->id,
            'date' => '2026-06-23',
            'month' => '2026-06',
        ]));
        $filtered->assertOk();
        $filtered->assertViewHas('schedules', function ($schedules) use ($closed): bool {
            $items = collect($schedules->items());

            return $schedules->total() === 1 && $items->first()['id'] === $closed->id;
        });
    }

    public function test_schedule_detail_visibility_and_registration_setting(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-15 10:00:00', 'Asia/Jakarta'));

        $scheme = $this->publishedScheme(['name' => 'Skema Detail Jadwal']);
        $mitra = Mitra::factory()->create(['name' => 'Mitra Detail Jadwal']);
        $tuk = Tuk::factory()->create(['mitra_id' => $mitra->id, 'name' => 'TUK Detail Jadwal']);

        $schedule = $this->publicSchedule($scheme, [
            'tuk_id' => $tuk->id,
            'mitra_id' => $mitra->id,
            'title' => 'Jadwal Detail Publik',
            'schedule_number' => 'JAD-DETAIL-001',
            'status' => ScheduleStatus::Open,
            'assessment_date' => '2026-06-20',
            'registration_deadline' => '2026-06-18',
            'participant_capacity' => 12,
            'participant_count' => 2,
            'room_name' => 'Ruang Uji A',
            'location_name' => 'Gedung Uji',
            'show_schedule_number_public' => true,
            'show_mitra_public' => true,
        ]);

        $this->get(route('public.schedules.show', $schedule))
            ->assertOk()
            ->assertSee('Skema Detail Jadwal')
            ->assertSee('JAD-DETAIL-001')
            ->assertSee('TUK Detail Jadwal')
            ->assertSee('Mitra Detail Jadwal')
            ->assertSee('Ruang Uji A')
            ->assertSee('Pendaftaran dibuka')
            ->assertSee(route('register.asesi.form'), false);

        $this->setSetting('public_portal_registration_enabled', '0');
        $this->get(route('public.schedules.show', $schedule))
            ->assertOk()
            ->assertDontSee(route('register.asesi.form'), false);

        $this->setSetting('public_portal_registration_enabled', '1');

        $private = AssessmentSchedule::factory()->create([
            'scheme_id' => $scheme->id,
            'status' => ScheduleStatus::Open,
            'is_public' => false,
            'public_published_at' => null,
        ]);
        $this->get(route('public.schedules.show', $private))->assertNotFound();

        $futurePublish = $this->publicSchedule($scheme, [
            'status' => ScheduleStatus::Open,
            'public_published_at' => now()->addDay(),
        ]);
        $this->get(route('public.schedules.show', $futurePublish))->assertNotFound();

        $draftScheme = Scheme::factory()->draft()->create(['name' => 'Skema Draft Jadwal']);
        $scheduleDraftScheme = $this->publicSchedule($scheme, ['status' => ScheduleStatus::Open]);
        $scheduleDraftScheme->scheme_id = $draftScheme->id;
        $scheduleDraftScheme->save();
        $this->get(route('public.schedules.show', $scheduleDraftScheme))->assertNotFound();
    }

    public function test_ongoing_page_derives_statuses_from_time_and_protects_asesi_privacy(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-15 10:00:00', 'Asia/Jakarta'));

        $scheme = $this->publishedScheme(['name' => 'Skema Uji Berlangsung']);
        $assessorHidden = Assessor::factory()->create(['name' => 'Asesor Privat Tersembunyi']);
        $assessorPublic = Assessor::factory()->create(['name' => 'Asesor Publik Tampil']);

        $running = $this->publicSchedule($scheme, [
            'status' => ScheduleStatus::Confirmed,
            'assessment_date' => '2026-06-15',
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
            'show_assessor_public' => false,
        ]);
        $cancelled = $this->publicSchedule($scheme, [
            'status' => ScheduleStatus::Cancelled,
            'assessment_date' => '2026-06-15',
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
        ]);
        $rescheduled = $this->publicSchedule($scheme, [
            'status' => ScheduleStatus::Rescheduled,
            'assessment_date' => '2026-06-15',
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
        ]);
        $completed = $this->publicSchedule($scheme, [
            'status' => ScheduleStatus::Completed,
            'assessment_date' => '2026-06-15',
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
        ]);
        $later = $this->publicSchedule($scheme, [
            'status' => ScheduleStatus::Scheduled,
            'assessment_date' => '2026-06-15',
            'start_time' => '13:00:00',
            'end_time' => '15:00:00',
            'show_assessor_public' => true,
        ]);

        ScheduleAssessor::create([
            'assignment_number' => 'ASG-PUBLIK-1',
            'assessment_schedule_id' => $running->id,
            'assessor_id' => $assessorHidden->id,
            'role' => 'member',
            'status' => 'confirmed',
            'assigned_at' => now(),
        ]);
        ScheduleAssessor::create([
            'assignment_number' => 'ASG-PUBLIK-2',
            'assessment_schedule_id' => $later->id,
            'assessor_id' => $assessorPublic->id,
            'role' => 'member',
            'status' => 'confirmed',
            'assigned_at' => now(),
        ]);

        // Peserta dengan data pribadi tidak boleh tampil di halaman publik.
        $registration = \App\Modules\Registration\Models\Registration::factory()->create([
            'scheme_id' => $scheme->id,
        ]);
        $registration->applicant->forceFill(['name' => 'Rahasia Asesi Publik', 'nik' => '3201999999990001'])->save();
        ScheduleApplicant::create([
            'assessment_schedule_id' => $running->id,
            'registration_id' => $registration->id,
            'applicant_id' => $registration->applicant_id,
            'status' => 'confirmed',
            'registered_at' => now(),
        ]);

        $response = $this->get(route('public.ongoing'));
        $response->assertOk();
        $response->assertViewHas('items', function ($items) use ($running, $cancelled, $rescheduled, $completed, $later): bool {
            $statuses = $items->pluck('status', 'id')->all();

            return ($statuses[$running->id] ?? null) === 'Sedang berlangsung'
                && ($statuses[$cancelled->id] ?? null) === 'Dibatalkan'
                && ($statuses[$rescheduled->id] ?? null) === 'Ditunda'
                && ($statuses[$completed->id] ?? null) === 'Selesai'
                && ($statuses[$later->id] ?? null) === 'Belum dimulai';
        });
        $response->assertSee('Asesor Publik Tampil');
        $response->assertDontSee('Asesor Privat Tersembunyi');
        $response->assertDontSee('Rahasia Asesi Publik');
        $response->assertDontSee('3201999999990001');

        $this->setSetting('public_portal_ongoing_publication', '0');
        $disabled = $this->get(route('public.ongoing'));
        $disabled->assertOk();
        $disabled->assertSee('sedang tidak ditampilkan');
        $disabled->assertViewHas('enabled', false);
        $disabled->assertDontSee('Asesor Publik Tampil');
    }

    public function test_guides_support_search_toc_faq_pdf_and_hide_non_public_content(): void
    {
        Storage::fake('local');

        $pdfPath = 'public-portal/guides/panduan-uji.pdf';
        Storage::disk('local')->put($pdfPath, '%PDF-1.4 test content');

        $guide = PublicGuide::create([
            'title' => 'Panduan Uji Unik',
            'slug' => 'panduan-uji-unik',
            'category' => 'Kategori Uji',
            'summary' => 'Ringkasan panduan uji unik.',
            'content' => '<h2>Langkah Pertama</h2><p>Isi panduan uji unik.</p><h3>Rincian Langkah</h3><p>Detail.</p>',
            'video_url' => 'https://example.test/video-panduan',
            'pdf_path' => $pdfPath,
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);
        PublicGuide::create([
            'title' => 'Panduan Draft Tersembunyi',
            'slug' => 'panduan-draft-tersembunyi',
            'content' => '<p>Draft.</p>',
            'status' => 'draft',
        ]);
        PublicGuide::create([
            'title' => 'Panduan Terjadwal Tersembunyi',
            'slug' => 'panduan-terjadwal-tersembunyi',
            'content' => '<p>Terjadwal.</p>',
            'status' => 'published',
            'published_at' => now()->addDay(),
        ]);

        PublicFaq::create([
            'question' => 'Pertanyaan Publik Unik XYZ?',
            'answer' => 'Jawaban publik unik XYZ.',
            'category' => 'Umum',
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);
        PublicFaq::create([
            'question' => 'Pertanyaan Draft Tersembunyi?',
            'answer' => 'Tidak tampil.',
            'status' => 'draft',
        ]);

        $index = $this->get(route('public.guides.index', ['search' => 'Panduan Uji Unik']));
        $index->assertOk()
            ->assertSee('Panduan Uji Unik')
            ->assertDontSee('Panduan Draft Tersembunyi')
            ->assertDontSee('Panduan Terjadwal Tersembunyi')
            ->assertSee('Pertanyaan Publik Unik XYZ?')
            ->assertDontSee('Pertanyaan Draft Tersembunyi?');

        $this->get(route('public.guides.index', ['category' => 'Kategori Uji']))
            ->assertOk()
            ->assertSee('Panduan Uji Unik')
            ->assertDontSee('Panduan Draft Tersembunyi');

        $show = $this->get(route('public.guides.show', $guide->slug));
        $show->assertOk()
            ->assertSee('Langkah Pertama')
            ->assertSee('Rincian Langkah')
            ->assertSee('href="#bagian-1"', false)
            ->assertSee('id="bagian-1"', false)
            ->assertSee('id="bagian-2"', false)
            ->assertSee('https://example.test/video-panduan', false)
            ->assertSee(route('public.guides.pdf', $guide->slug), false)
            ->assertSee('Pertanyaan Publik Unik XYZ?')
            ->assertDontSee('Pertanyaan Draft Tersembunyi?');

        $this->get(route('public.guides.show', ['slug' => $guide->slug, 'search' => 'tidak-ada-faq-xyz']))
            ->assertOk()
            ->assertDontSee('Pertanyaan Publik Unik XYZ?')
            ->assertSee('Tidak ada FAQ yang cocok dengan pencarian.');

        $download = $this->get(route('public.guides.pdf', $guide->slug));
        $download->assertOk();
        $download->assertHeader('content-type', 'application/pdf');

        $this->get(route('public.guides.show', 'panduan-draft-tersembunyi'))->assertNotFound();
        $this->get(route('public.guides.show', 'panduan-terjadwal-tersembunyi'))->assertNotFound();
        $this->get(route('public.guides.pdf', 'panduan-draft-tersembunyi'))->assertNotFound();
    }

    public function test_profile_page_displays_identity_and_current_public_stats(): void
    {
        $this->setSetting('lsp_name', 'LSP Profil Uji');
        $this->setSetting('lsp_address', 'Alamat Profil Uji');
        $this->publishedScheme(['name' => 'Skema Profil Publik']);
        Scheme::factory()->draft()->create(['name' => 'Skema Profil Draft']);

        $this->get(route('public.profile'))
            ->assertOk()
            ->assertSee('LSP Profil Uji')
            ->assertSee('Alamat Profil Uji')
            ->assertDontSee('Skema Profil Draft')
            ->assertViewHas('stats', function (array $stats): bool {
                return $stats['active_schemes'] === 1
                    && $stats['guides'] >= 10
                    && $stats['faqs'] >= 8;
            });
    }

    public function test_home_redirects_authenticated_users_to_dashboard(): void
    {
        $user = \App\Models\User::factory()->create();

        $this->actingAs($user)->get(route('home'))->assertRedirect(route('dashboard'));
    }

    /** @param array<string, mixed> $overrides */
    private function publishedScheme(array $overrides = []): Scheme
    {
        return Scheme::factory()->create(array_merge([
            'status' => SchemeStatus::Active,
            'is_active' => true,
            'published_at' => now()->subDay(),
            'effective_until' => now()->addYear()->toDateString(),
        ], $overrides));
    }

    /** @param array<string, mixed> $overrides */
    private function publicSchedule(Scheme $scheme, array $overrides = []): AssessmentSchedule
    {
        return AssessmentSchedule::factory()->create(array_merge([
            'scheme_id' => $scheme->id,
            'status' => ScheduleStatus::Scheduled,
            'assessment_date' => now()->addDays(5)->toDateString(),
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
            'registration_deadline' => now()->addDays(3)->toDateString(),
            'participant_capacity' => 10,
            'participant_count' => 0,
            'is_public' => true,
            'public_published_at' => now()->subDay(),
            'show_schedule_number_public' => false,
            'show_mitra_public' => false,
            'show_assessor_public' => false,
        ], $overrides));
    }

    private function setSetting(string $key, ?string $value): void
    {
        SystemSetting::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => $value,
                'type' => 'string',
                'group' => str_starts_with($key, 'public_portal_') ? 'public_portal' : 'identity',
                'is_public' => true,
            ],
        );
    }
}
