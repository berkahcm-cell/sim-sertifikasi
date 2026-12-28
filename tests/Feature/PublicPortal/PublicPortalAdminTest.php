<?php

namespace Tests\Feature\PublicPortal;

use App\Enums\ScheduleStatus;
use App\Enums\SchemeStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\SystemSetting;
use App\Models\User;
use App\Modules\PublicPortal\Models\PublicAnnouncement;
use App\Modules\PublicPortal\Models\PublicBanner;
use App\Modules\PublicPortal\Models\PublicFaq;
use App\Modules\PublicPortal\Models\PublicGuide;
use App\Modules\PublicPortal\Models\PublicPublicationHistory;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\SchemeManagement\Models\Scheme;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PublicPortalAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_guest_is_redirected_and_unauthorized_users_are_forbidden(): void
    {
        $this->get(route('admin.public-portal.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.public-portal.guides.index'))->assertRedirect(route('login'));
        $this->get(route('admin.public-portal.publications.index'))->assertRedirect(route('login'));

        $noRole = User::factory()->create();
        $this->actingAs($noRole)->get(route('admin.public-portal.dashboard'))->assertForbidden();

        $viewerRole = Role::create(['name' => 'portal_viewer_test', 'guard_name' => 'web']);
        $viewerRole->syncPermissions(['public_portal.view']);
        $viewer = User::factory()->create();
        $viewer->assignRole($viewerRole);

        $this->actingAs($viewer)->get(route('admin.public-portal.dashboard'))->assertOk();
        $this->actingAs($viewer)->get(route('admin.public-portal.guides.index'))->assertForbidden();
        $this->actingAs($viewer)->get(route('admin.public-portal.faqs.index'))->assertForbidden();
        $this->actingAs($viewer)->get(route('admin.public-portal.announcements.index'))->assertForbidden();
        $this->actingAs($viewer)->get(route('admin.public-portal.banners.index'))->assertForbidden();
        $this->actingAs($viewer)->get(route('admin.public-portal.publications.index'))->assertForbidden();
        $this->actingAs($viewer)->get(route('admin.public-portal.settings.edit'))->assertForbidden();

        $this->actingAs($viewer)->post(route('admin.public-portal.guides.store'), [
            'title' => 'Tidak Boleh',
            'content' => '<p>Tidak boleh.</p>',
            'status' => 'draft',
        ])->assertForbidden();

        $this->assertDatabaseMissing('public_guides', ['title' => 'Tidak Boleh']);
    }

    public function test_admin_lsp_can_render_all_portal_management_pages(): void
    {
        $admin = $this->adminLsp();

        foreach ([
            'admin.public-portal.dashboard',
            'admin.public-portal.guides.index',
            'admin.public-portal.guides.create',
            'admin.public-portal.faqs.index',
            'admin.public-portal.faqs.create',
            'admin.public-portal.announcements.index',
            'admin.public-portal.announcements.create',
            'admin.public-portal.banners.index',
            'admin.public-portal.banners.create',
            'admin.public-portal.publications.index',
            'admin.public-portal.settings.edit',
        ] as $routeName) {
            $response = $this->actingAs($admin)->get(route($routeName));
            $this->assertSame(200, $response->status(), 'Gagal membuka route '.$routeName);
        }

        $this->assertTrue(Route::has('assessment-schedules.publication.update'));
    }

    public function test_guide_crud_sanitizes_html_uploads_pdf_and_records_audit_and_history(): void
    {
        Storage::fake('local');
        $admin = $this->adminLsp();

        $pdf = UploadedFile::fake()->create('panduan-uji.pdf', 120, 'application/pdf');

        $response = $this->actingAs($admin)->post(route('admin.public-portal.guides.store'), [
            'title' => 'Panduan Baru Uji',
            'category' => 'Pengujian',
            'summary' => 'Ringkasan panduan baru.',
            'content' => '<h2>Judul Aman</h2><p>Konten sehat.</p><script>alert("xss")</script><a href="javascript:alert(1)" onclick="alert(2)">Tautan</a>',
            'video_url' => 'https://example.test/video',
            'pdf_file' => $pdf,
            'sort_order' => 5,
            'status' => 'draft',
        ]);

        $response->assertRedirect(route('admin.public-portal.guides.index'));
        $guide = PublicGuide::query()->where('title', 'Panduan Baru Uji')->firstOrFail();

        $this->assertStringNotContainsString('<script', $guide->content);
        $this->assertStringNotContainsString('onclick', $guide->content);
        $this->assertStringNotContainsString('javascript:', $guide->content);
        $this->assertStringContainsString('<h2>Judul Aman</h2>', $guide->content);
        $this->assertStringContainsString('<p>Konten sehat.</p>', $guide->content);
        $this->assertSame('draft', $guide->status);
        $this->assertNotNull($guide->pdf_path);
        $this->assertStringStartsWith('public-portal/guides/', $guide->pdf_path);
        Storage::disk('local')->assertExists($guide->pdf_path);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'public_portal.guide.created',
        ]);
        $this->assertDatabaseHas('public_publication_histories', [
            'publication_type' => 'guide',
            'publication_id' => $guide->id,
            'action' => 'created',
            'new_status' => 'draft',
        ]);

        $this->actingAs($admin)->get(route('admin.public-portal.guides.edit', $guide))->assertOk();

        $this->actingAs($admin)->post(route('admin.public-portal.guides.publish', $guide))
            ->assertRedirect();
        $guide->refresh();
        $this->assertSame('published', $guide->status);
        $this->assertNotNull($guide->published_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'public_portal.guide.published']);
        $this->assertDatabaseHas('public_publication_histories', [
            'publication_type' => 'guide',
            'publication_id' => $guide->id,
            'action' => 'published',
        ]);

        $this->actingAs($admin)->post(route('admin.public-portal.guides.unpublish', $guide))
            ->assertRedirect();
        $guide->refresh();
        $this->assertSame('unpublished', $guide->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'public_portal.guide.unpublished']);
        $this->assertDatabaseHas('public_publication_histories', [
            'publication_type' => 'guide',
            'publication_id' => $guide->id,
            'action' => 'unpublished',
        ]);

        $this->actingAs($admin)->put(route('admin.public-portal.guides.update', $guide), [
            'title' => 'Panduan Diperbarui Uji',
            'category' => 'Pengujian',
            'content' => '<p>Isi baru yang aman.</p>',
            'sort_order' => 5,
            'status' => 'published',
        ])->assertRedirect(route('admin.public-portal.guides.index'));

        $guide->refresh();
        $this->assertSame('Panduan Diperbarui Uji', $guide->title);
        $this->assertSame('published', $guide->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'public_portal.guide.updated']);

        $this->actingAs($admin)->delete(route('admin.public-portal.guides.destroy', $guide))
            ->assertRedirect(route('admin.public-portal.guides.index'));
        $this->assertDatabaseMissing('public_guides', ['id' => $guide->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'public_portal.guide.deleted']);
        $this->assertDatabaseHas('public_publication_histories', [
            'publication_type' => 'guide',
            'publication_id' => $guide->id,
            'action' => 'deleted',
        ]);
    }

    public function test_faq_announcement_and_banner_crud_are_sanitized_and_audited(): void
    {
        $admin = $this->adminLsp();

        // FAQ
        $this->actingAs($admin)->post(route('admin.public-portal.faqs.store'), [
            'question' => 'Pertanyaan Baru Uji?',
            'answer' => 'Jawaban baru uji.',
            'category' => 'Umum',
            'sort_order' => 3,
            'status' => 'published',
        ])->assertRedirect(route('admin.public-portal.faqs.index'));

        $faq = PublicFaq::query()->where('question', 'Pertanyaan Baru Uji?')->firstOrFail();
        $this->assertSame('published', $faq->status);
        $this->assertNotNull($faq->published_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'public_portal.faq.created']);
        $this->actingAs($admin)->get(route('admin.public-portal.faqs.edit', $faq))->assertOk();

        // Pengumuman
        $this->actingAs($admin)->post(route('admin.public-portal.announcements.store'), [
            'title' => 'Pengumuman Baru Uji',
            'slug' => 'pengumuman-baru-uji',
            'excerpt' => 'Ringkasan pengumuman.',
            'body' => '<p>Isi pengumuman sehat.</p><script>alert("xss")</script><img src=x onerror=alert(1)>',
            'is_featured' => '1',
            'status' => 'published',
        ])->assertRedirect(route('admin.public-portal.announcements.index'));

        $announcement = PublicAnnouncement::query()->where('slug', 'pengumuman-baru-uji')->firstOrFail();
        $this->assertStringNotContainsString('<script', $announcement->body);
        $this->assertStringNotContainsString('onerror', $announcement->body);
        $this->assertStringContainsString('<p>Isi pengumuman sehat.</p>', $announcement->body);
        $this->assertSame('published', $announcement->status);
        $this->assertTrue($announcement->is_featured);
        $this->assertNotNull($announcement->published_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'public_portal.announcement.created']);
        $this->actingAs($admin)->get(route('admin.public-portal.announcements.edit', $announcement))->assertOk();

        \Illuminate\Support\Facades\Auth::logout();
        $this->get(route('public.announcements.show', 'pengumuman-baru-uji'))
            ->assertOk()
            ->assertSee('Pengumuman Baru Uji')
            ->assertSee('Isi pengumuman sehat.')
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertDontSee('onerror=alert(1)', false);

        // Banner
        $this->actingAs($admin)->post(route('admin.public-portal.banners.store'), [
            'title' => 'Banner Baru Uji',
            'subtitle' => 'Subjudul banner.',
            'description' => 'Deskripsi banner.',
            'cta_label' => 'Lihat Skema',
            'cta_url' => '/skema-sertifikasi',
            'background_color' => 'linear-gradient(135deg,#1e3a8a,#2563eb)',
            'sort_order' => 1,
            'starts_at' => now()->subDay()->format('Y-m-d H:i:s'),
            'ends_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'status' => 'published',
        ])->assertRedirect(route('admin.public-portal.banners.index'));

        $banner = PublicBanner::query()->where('title', 'Banner Baru Uji')->firstOrFail();
        $this->assertSame('published', $banner->status);
        $this->assertNotNull($banner->published_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'public_portal.banner.created']);
        $this->actingAs($admin)->get(route('admin.public-portal.banners.edit', $banner))->assertOk();

        // Hapus FAQ untuk memastikan audit penghapusan juga tercatat.
        $this->actingAs($admin)->delete(route('admin.public-portal.faqs.destroy', $faq))->assertRedirect();
        $this->assertDatabaseMissing('public_faqs', ['id' => $faq->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'public_portal.faq.deleted']);
        $this->assertNotNull(PublicPublicationHistory::query()->where('publication_type', 'faq')->latest('id')->first());
        $this->assertNotNull(AuditLog::query()->where('user_id', $admin->id)->latest('id')->first());
    }

    public function test_scheme_and_schedule_publication_update_visibility_history_and_audit(): void
    {
        $admin = $this->adminLsp();

        $scheme = Scheme::factory()->create([
            'status' => SchemeStatus::Active,
            'is_active' => true,
            'published_at' => null,
        ]);

        $this->actingAs($admin)->post(route('admin.public-portal.publications.schemes.publish', $scheme))
            ->assertRedirect();
        $this->assertNotNull($scheme->fresh()->published_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'public_portal.scheme.published']);
        $this->assertDatabaseHas('public_publication_histories', [
            'publication_type' => 'scheme',
            'publication_id' => $scheme->id,
            'action' => 'published',
            'new_status' => 'published',
        ]);

        // Skema nonaktif/draft tidak boleh dipublikasikan.
        $draft = Scheme::factory()->draft()->create(['name' => 'Skema Draft Tidak Boleh Publik']);
        $this->actingAs($admin)->from(route('admin.public-portal.publications.index'))
            ->post(route('admin.public-portal.publications.schemes.publish', $draft))
            ->assertRedirect(route('admin.public-portal.publications.index'))
            ->assertSessionHasErrors('scheme');
        $this->assertNull($draft->fresh()->published_at);

        $this->actingAs($admin)->post(route('admin.public-portal.publications.schemes.unpublish', $scheme))
            ->assertRedirect();
        $this->assertNull($scheme->fresh()->published_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'public_portal.scheme.unpublished']);

        // Publikasikan kembali untuk pengujian jadwal.
        $this->actingAs($admin)->post(route('admin.public-portal.publications.schemes.publish', $scheme));

        $schedule = AssessmentSchedule::factory()->create([
            'scheme_id' => $scheme->id,
            'status' => ScheduleStatus::Open,
            'assessment_date' => now()->addDays(4)->toDateString(),
            'registration_deadline' => now()->addDays(2)->toDateString(),
            'is_public' => false,
            'public_published_at' => null,
            'show_schedule_number_public' => false,
            'show_mitra_public' => false,
            'show_assessor_public' => false,
        ]);

        $this->actingAs($admin)->post(route('admin.public-portal.publications.schedules.update', $schedule), [
            'is_public' => '1',
            'show_schedule_number_public' => '1',
            'show_mitra_public' => '1',
            'show_assessor_public' => '0',
        ])->assertRedirect();

        $schedule->refresh();
        $this->assertTrue($schedule->is_public);
        $this->assertNotNull($schedule->public_published_at);
        $this->assertTrue($schedule->show_schedule_number_public);
        $this->assertTrue($schedule->show_mitra_public);
        $this->assertFalse($schedule->show_assessor_public);
        $this->assertDatabaseHas('audit_logs', ['action' => 'public_portal.schedule.updated']);
        $this->assertDatabaseHas('public_publication_histories', [
            'publication_type' => 'schedule',
            'publication_id' => $schedule->id,
            'action' => 'published',
            'new_status' => 'published',
        ]);

        \Illuminate\Support\Facades\Auth::logout();
        $this->get(route('public.schedules.show', $schedule))->assertOk();
        $this->get(route('public.schedules.index'))->assertOk()->assertSee($scheme->name);

        // Tarik publikasi jadwal.
        $this->actingAs($admin)->post(route('admin.public-portal.publications.schedules.update', $schedule), [
            'is_public' => '0',
            'show_schedule_number_public' => '0',
            'show_mitra_public' => '0',
            'show_assessor_public' => '0',
        ])->assertRedirect();

        $schedule->refresh();
        $this->assertFalse($schedule->is_public);
        $this->assertNull($schedule->public_published_at);
        $this->assertDatabaseHas('public_publication_histories', [
            'publication_type' => 'schedule',
            'publication_id' => $schedule->id,
            'action' => 'unpublished',
            'new_status' => 'private',
        ]);

        \Illuminate\Support\Facades\Auth::logout();
        $this->get(route('public.schedules.show', $schedule))->assertNotFound();
    }

    public function test_schedule_publication_route_in_scheduling_module_uses_same_rules(): void
    {
        $admin = $this->adminLsp();
        $scheme = Scheme::factory()->create([
            'status' => SchemeStatus::Active,
            'is_active' => true,
            'published_at' => now()->subDay(),
        ]);
        $schedule = AssessmentSchedule::factory()->create([
            'scheme_id' => $scheme->id,
            'status' => ScheduleStatus::Scheduled,
            'is_public' => false,
        ]);

        $this->actingAs($admin)->post(route('assessment-schedules.publication.update', $schedule), [
            'is_public' => '1',
            'show_mitra_public' => '1',
        ])->assertRedirect();

        $this->assertTrue($schedule->fresh()->is_public);
        $this->assertNotNull($schedule->fresh()->public_published_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'public_portal.schedule.updated']);
    }

    public function test_portal_settings_toggle_publication_switches_and_record_audit_and_history(): void
    {
        $admin = $this->adminLsp();

        $this->actingAs($admin)->put(route('admin.public-portal.settings.update'), [
            'ongoing_publication' => '0',
            'registration_enabled' => '0',
        ])->assertRedirect(route('admin.public-portal.settings.edit'));

        $this->assertDatabaseHas('system_settings', [
            'key' => 'public_portal_ongoing_publication',
            'value' => '0',
            'group' => 'public_portal',
        ]);
        $this->assertDatabaseHas('system_settings', [
            'key' => 'public_portal_registration_enabled',
            'value' => '0',
            'group' => 'public_portal',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'public_portal.settings.updated']);
        $this->assertDatabaseHas('public_publication_histories', [
            'publication_type' => 'settings',
            'action' => 'updated',
        ]);

        $this->actingAs($admin)->get(route('public.ongoing'))
            ->assertOk()
            ->assertViewHas('enabled', false)
            ->assertSee('sedang tidak ditampilkan');

        // Aktifkan kembali.
        $this->actingAs($admin)->put(route('admin.public-portal.settings.update'), [
            'ongoing_publication' => '1',
            'registration_enabled' => '1',
        ]);

        $this->assertSame('1', SystemSetting::query()->where('key', 'public_portal_ongoing_publication')->value('value'));
        $this->assertSame('1', SystemSetting::query()->where('key', 'public_portal_registration_enabled')->value('value'));
    }

    private function adminLsp(): User
    {
        return User::factory()->withRole(UserRole::AdminLsp)->create();
    }
}
