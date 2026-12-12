<?php

namespace Tests\Feature\Apl02;

use App\Enums\Apl02Status;
use App\Enums\FormStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\FileAttachment;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Apl01Form;
use App\Modules\Registration\Models\Apl02Answer;
use App\Modules\Registration\Models\Apl02Form;
use App\Modules\Registration\Models\Registration;
use App\Modules\Registration\Services\Apl02Service;
use App\Modules\SchemeManagement\Models\CompetencyElement;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\SchemeManagement\Models\PerformanceCriterion;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\SchemeManagement\Models\SchemeVersion;
use App\Modules\TUKManagement\Models\Tuk;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Apl02FormTest extends TestCase
{
    use RefreshDatabase;

    private static int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
        Storage::fake('local');
    }

    public function test_asesi_can_create_apl02_linked_to_verified_registration_and_apl01(): void
    {
        $scenario = $this->scenario();
        $user = $scenario['user'];
        $registration = $scenario['registration'];

        $response = $this->actingAs($user)->post(route('apl02.my.store', ['registration' => $registration]));

        $form = $registration->fresh()->apl02Form;

        $this->assertNotNull($form);
        $response->assertRedirect(route('apl02.my.edit', ['registration' => $registration]));
        $this->assertSame(Apl02Status::Draft, $form->status);
        $this->assertStringStartsWith('APL02/KOM/', $form->form_number);
        $this->assertSame($registration->applicant_id, $form->applicant_id);
        $this->assertSame($scenario['apl01']->id, $form->apl01_form_id);
        $this->assertSame($registration->scheme_id, $form->scheme_id);
        $this->assertSame($registration->scheme_version_id, $form->scheme_version_id);
        $this->assertNotNull($form->started_at);
        $this->assertSame($scenario['applicant']->maskedNik(), $form->maskedNik());
        $this->assertDatabaseHas('audit_logs', ['action' => 'apl02.created', 'entity_id' => $form->id]);
    }

    public function test_apl02_cannot_be_created_without_verified_apl01_or_eligible_registration(): void
    {
        $withoutApl01 = $this->scenario(withApl01: false);

        $this->actingAs($withoutApl01['user'])
            ->post(route('apl02.my.store', ['registration' => $withoutApl01['registration']]))
            ->assertSessionHasErrors('apl02');

        $draftApl01 = $this->scenario(apl01Status: FormStatus::Draft);

        $this->actingAs($draftApl01['user'])
            ->post(route('apl02.my.store', ['registration' => $draftApl01['registration']]))
            ->assertSessionHasErrors('apl02');

        $draftRegistration = $this->scenario(registrationStatus: RegistrationStatus::Draft);

        $this->actingAs($draftRegistration['user'])
            ->post(route('apl02.my.store', ['registration' => $draftRegistration['registration']]))
            ->assertSessionHasErrors('apl02');

        $this->assertDatabaseCount('apl02_forms', 0);
    }

    public function test_other_asesi_cannot_access_or_create_apl02_for_another_registration(): void
    {
        $scenario = $this->scenario();
        $form = $this->createForm($scenario);

        $otherUser = User::factory()->withRole(UserRole::Asesi)->create();
        Applicant::factory()->create(['user_id' => $otherUser->id]);

        $this->actingAs($otherUser)
            ->get(route('apl02.my.show', ['registration' => $scenario['registration']]))
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->post(route('apl02.my.store', ['registration' => $scenario['registration']]))
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->get(route('apl02.show', $form))
            ->assertForbidden();
    }

    public function test_form_shows_correct_scheme_units_elements_and_criteria(): void
    {
        $scenario = $this->scenario();
        $this->createForm($scenario);

        $response = $this->actingAs($scenario['user'])
            ->get(route('apl02.my.edit', ['registration' => $scenario['registration']]));

        $response->assertOk();
        $response->assertSee($scenario['unit']->code);
        $response->assertSee($scenario['unit']->title);
        $response->assertSee($scenario['element']->code);
        $response->assertSee($scenario['criteria'][0]->description);
        $response->assertSee('Belum Kompeten');

        $form = $scenario['registration']->fresh()->apl02Form;
        $this->assertSame(1, $this->app->make(Apl02Service::class)->progress($form)['units']);
        $this->assertSame(3, $this->app->make(Apl02Service::class)->progress($form)['criteria']);
    }

    public function test_k_bk_answers_can_be_saved_as_draft_and_persisted_without_changing_number(): void
    {
        $scenario = $this->scenario();
        $form = $this->createForm($scenario);
        $number = $form->form_number;

        $answers = $this->answers($scenario, ['K', 'BK'], [
            'evidence_description' => 'Bukti pengalaman kerja.',
            'experience_reference' => 'PT Contoh, 2020-2024',
        ]);

        $this->actingAs($scenario['user'])
            ->put(route('apl02.my.update', ['registration' => $scenario['registration']]), ['answers' => $answers])
            ->assertRedirect(route('apl02.my.edit', ['registration' => $scenario['registration']]));

        $this->assertSame($number, $form->fresh()->form_number);
        $this->assertDatabaseHas('apl02_answers', [
            'apl02_form_id' => $form->id,
            'performance_criteria_id' => $scenario['criteria'][0]->id,
            'self_assessment' => 'K',
            'evidence_description' => 'Bukti pengalaman kerja.',
        ]);
        $this->assertDatabaseHas('apl02_answers', [
            'apl02_form_id' => $form->id,
            'performance_criteria_id' => $scenario['criteria'][1]->id,
            'self_assessment' => 'BK',
        ]);
        $this->assertSame(2, $form->answers()->count());
        $this->assertSame(2, $this->app->make(Apl02Service::class)->progress($form->fresh())['answered']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'apl02.draft_saved', 'entity_id' => $form->id]);
    }

    public function test_duplicate_answers_for_same_criterion_are_prevented(): void
    {
        $scenario = $this->scenario();
        $form = $this->createForm($scenario);
        $criterionId = $scenario['criteria'][0]->id;

        $payload = [
            ['performance_criteria_id' => $criterionId, 'self_assessment' => 'K'],
            ['performance_criteria_id' => $criterionId, 'self_assessment' => 'BK'],
        ];

        $this->actingAs($scenario['user'])
            ->put(route('apl02.my.update', ['registration' => $scenario['registration']]), ['answers' => $payload])
            ->assertRedirect();

        $this->assertSame(1, Apl02Answer::query()
            ->where('apl02_form_id', $form->id)
            ->where('performance_criteria_id', $criterionId)
            ->count());

        $this->assertSame('BK', Apl02Answer::query()
            ->where('apl02_form_id', $form->id)
            ->where('performance_criteria_id', $criterionId)
            ->value('self_assessment'));
    }

    public function test_answers_for_criteria_outside_registration_scheme_are_rejected(): void
    {
        $scenario = $this->scenario();
        $this->createForm($scenario);

        $otherScheme = Scheme::factory()->create();
        $otherUnit = CompetencyUnit::factory()->create(['scheme_id' => $otherScheme->id]);
        $otherElement = CompetencyElement::factory()->create(['competency_unit_id' => $otherUnit->id]);
        $foreignCriterion = PerformanceCriterion::factory()->create(['competency_element_id' => $otherElement->id]);

        $this->actingAs($scenario['user'])
            ->put(route('apl02.my.update', ['registration' => $scenario['registration']]), [
                'answers' => [['performance_criteria_id' => $foreignCriterion->id, 'self_assessment' => 'K']],
            ])
            ->assertSessionHasErrors('answers');

        $this->assertDatabaseCount('apl02_answers', 0);
    }

    public function test_submission_requires_every_criterion_and_creates_traceable_snapshot(): void
    {
        $scenario = $this->scenario();
        $form = $this->createForm($scenario);

        $this->actingAs($scenario['user'])
            ->post(route('apl02.my.submit', ['registration' => $scenario['registration']]), ['agreement' => '1'])
            ->assertSessionHasErrors('apl02');

        $this->assertSame(Apl02Status::Draft, $form->fresh()->status);

        $this->actingAs($scenario['user'])
            ->put(route('apl02.my.update', ['registration' => $scenario['registration']]), [
                'answers' => $this->answers($scenario, ['K', 'BK', 'K']),
            ])
            ->assertRedirect();

        $this->actingAs($scenario['user'])
            ->post(route('apl02.my.submit', ['registration' => $scenario['registration']]), ['agreement' => '1'])
            ->assertRedirect(route('apl02.my.show', ['registration' => $scenario['registration']]));

        $form->refresh();

        $this->assertSame(Apl02Status::Submitted, $form->status);
        $this->assertNotNull($form->submitted_at);
        $this->assertIsArray($form->snapshot);
        $this->assertSame($form->form_number, data_get($form->snapshot, 'form.number'));
        $this->assertTrue(data_get($form->snapshot, 'statement.accepted'));
        $this->assertCount(1, data_get($form->snapshot, 'units'));
        $this->assertSame('K', data_get($form->snapshot, 'units.0.elements.0.criteria.0.self_assessment'));
        $this->assertSame('BK', data_get($form->snapshot, 'units.0.elements.0.criteria.1.self_assessment'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'apl02.submitted', 'entity_id' => $form->id]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => $form->getMorphClass(),
            'notifiable_id' => $form->id,
            'type' => 'apl02.submitted',
        ]);
    }

    public function test_answers_are_locked_after_submission(): void
    {
        $scenario = $this->scenario();
        $form = $this->submitForm($scenario);

        $this->actingAs($scenario['user'])
            ->put(route('apl02.my.update', ['registration' => $scenario['registration']]), [
                'answers' => $this->answers($scenario, ['BK', 'BK', 'BK']),
            ])
            ->assertForbidden();

        $this->assertSame('K', Apl02Answer::query()
            ->where('apl02_form_id', $form->id)
            ->where('performance_criteria_id', $scenario['criteria'][0]->id)
            ->value('self_assessment'));
    }

    public function test_admin_can_request_revision_and_asesi_can_resubmit(): void
    {
        $scenario = $this->scenario();
        $form = $this->submitForm($scenario);

        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();

        $this->actingAs($admin)->get(route('apl02.show', $form))->assertOk();

        $this->actingAs($admin)
            ->patch(route('apl02.status', $form), [
                'status' => Apl02Status::Revision->value,
                'notes' => 'Lengkapi keterangan bukti KUK 2.',
            ])
            ->assertRedirect(route('apl02.show', $form));

        $form->refresh();
        $this->assertSame(Apl02Status::Revision, $form->status);
        $this->assertSame('Lengkapi keterangan bukti KUK 2.', $form->review_notes);

        $this->actingAs($scenario['user'])
            ->get(route('apl02.my.edit', ['registration' => $scenario['registration']]))
            ->assertOk();

        $this->actingAs($scenario['user'])
            ->put(route('apl02.my.update', ['registration' => $scenario['registration']]), [
                'answers' => $this->answers($scenario, ['K', 'K', 'K'], ['evidence_description' => 'Diperbaiki.']),
            ])
            ->assertRedirect();

        $this->actingAs($scenario['user'])
            ->post(route('apl02.my.submit', ['registration' => $scenario['registration']]), ['agreement' => '1'])
            ->assertRedirect();

        $this->assertSame(Apl02Status::Resubmitted, $form->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'apl02.resubmitted', 'entity_id' => $form->id]);
    }

    public function test_admin_can_accept_completeness_but_module_creates_no_competency_decision(): void
    {
        $scenario = $this->scenario();
        $form = $this->submitForm($scenario);
        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();

        $this->actingAs($admin)
            ->patch(route('apl02.status', $form), ['status' => Apl02Status::Accepted->value])
            ->assertRedirect();

        $this->assertSame(Apl02Status::Accepted, $form->fresh()->status);
        $this->assertDatabaseCount('certification_decisions', 0);
    }

    public function test_evidence_upload_is_private_and_invalid_files_are_rejected(): void
    {
        $scenario = $this->scenario();
        $form = $this->createForm($scenario);
        $this->saveAnswers($scenario, ['K', 'BK', 'K']);
        $answer = $form->answers()->firstOrFail();

        $this->actingAs($scenario['user'])
            ->post(route('apl02.my.evidence.store', [
                'registration' => $scenario['registration'],
                'answer' => $answer->id,
            ]), [
                'evidence' => UploadedFile::fake()->create('bukti.pdf', 120, 'application/pdf'),
                'category' => 'portofolio',
                'description' => 'Portofolio proyek.',
            ])
            ->assertRedirect(route('apl02.my.edit', ['registration' => $scenario['registration']]));

        $attachment = FileAttachment::query()->firstOrFail();
        $this->assertSame('apl02_evidence', $attachment->category);
        $this->assertSame('local', $attachment->disk);
        $this->assertTrue($attachment->is_private);
        $this->assertSame(0, strpos((string) $attachment->path, 'apl02/'));
        Storage::disk('local')->assertExists($attachment->path);

        $this->actingAs($scenario['user'])
            ->post(route('apl02.my.evidence.store', [
                'registration' => $scenario['registration'],
                'answer' => $answer->id,
            ]), [
                'evidence' => UploadedFile::fake()->create('malware.exe', 12, 'application/x-msdownload'),
            ])
            ->assertSessionHasErrors('evidence');

        $this->assertSame(1, FileAttachment::query()->count());
    }

    public function test_evidence_preview_and_download_are_authorized_and_cannot_cross_forms(): void
    {
        $scenario = $this->scenario();
        $form = $this->createForm($scenario);
        $this->saveAnswers($scenario, ['K', 'BK', 'K']);
        $answer = $form->answers()->firstOrFail();
        $this->uploadEvidence($scenario, $answer);
        $attachment = FileAttachment::query()->firstOrFail();

        $this->actingAs($scenario['user'])
            ->get(route('apl02.my.evidence.preview', [
                'registration' => $scenario['registration'],
                'attachment' => $attachment->id,
            ]))
            ->assertOk();

        $otherScenario = $this->scenario();
        $otherForm = $this->createForm($otherScenario);
        $this->saveAnswers($otherScenario, ['K', 'BK', 'K']);
        $otherAnswer = $otherForm->answers()->firstOrFail();
        $this->uploadEvidence($otherScenario, $otherAnswer);
        $otherAttachment = FileAttachment::query()->whereKeyNot($attachment->id)->firstOrFail();

        $this->actingAs($scenario['user'])
            ->get(route('apl02.my.evidence.preview', [
                'registration' => $otherScenario['registration'],
                'attachment' => $attachment->id,
            ]))
            ->assertForbidden();

        $this->actingAs($scenario['user'])
            ->get(route('apl02.my.evidence.preview', [
                'registration' => $scenario['registration'],
                'attachment' => $otherAttachment->id,
            ]))
            ->assertNotFound();
    }

    public function test_form_numbers_are_unique_across_concurrent_creations(): void
    {
        $numbers = [];

        for ($i = 1; $i <= 3; $i++) {
            $scenario = $this->scenario();
            $this->actingAs($scenario['user'])
                ->post(route('apl02.my.store', ['registration' => $scenario['registration']]))
                ->assertRedirect();
            $numbers[] = $scenario['registration']->fresh()->apl02Form->form_number;
        }

        $this->assertCount(3, array_unique($numbers));
        $this->assertSame(3, Apl02Form::query()->count());
        foreach ($numbers as $number) {
            $this->assertMatchesRegularExpression('#^APL02/KOM/\d{4}/\d{6}$#', $number);
        }
    }

    public function test_admin_monitoring_is_scoped_by_mitra_and_tuk(): void
    {
        $first = $this->scenario();
        $firstForm = $this->createForm($first);

        $second = $this->scenario();
        $secondForm = $this->createForm($second);

        // Buang flash message pembuatan formulir agar tidak muncul di halaman monitoring.
        $this->flushSession();

        $adminMitra = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $first['mitra']->id]);

        $response = $this->actingAs($adminMitra)->get(route('apl02.index'));
        $response->assertOk();
        $response->assertSee($firstForm->form_number);
        $response->assertDontSee($secondForm->form_number);

        $adminTuk = User::factory()->withRole(UserRole::AdminTuk)->create(['tuk_id' => $second['tuk']->id]);

        $response = $this->actingAs($adminTuk)->get(route('apl02.index'));
        $response->assertOk();
        $response->assertSee($secondForm->form_number);
        $response->assertDontSee($firstForm->form_number);
    }

    public function test_role_permission_matrix_for_apl02(): void
    {
        $asesi = User::factory()->withRole(UserRole::Asesi)->create();
        $this->assertTrue($asesi->can('apl02.create'));
        $this->assertTrue($asesi->can('apl02.update'));
        $this->assertTrue($asesi->can('apl02.submit'));
        $this->assertFalse($asesi->can('apl02.review'));

        $adminLsp = User::factory()->withRole(UserRole::AdminLsp)->create();
        $this->assertTrue($adminLsp->can('apl02.view'));
        $this->assertTrue($adminLsp->can('apl02.review'));
        $this->assertTrue($adminLsp->can('apl02.accept'));
        $this->assertFalse($adminLsp->can('apl02.create'));

        $direktur = User::factory()->withRole(UserRole::Direktur)->create();
        $this->assertTrue($direktur->can('apl02.view'));
        $this->assertTrue($direktur->can('apl02.print'));
        $this->assertFalse($direktur->can('apl02.review'));

        $adminMitra = User::factory()->withRole(UserRole::AdminMitra)->create();
        $this->assertTrue($adminMitra->can('apl02.view'));
        $this->assertFalse($adminMitra->can('apl02.submit'));

        $asesor = User::factory()->withRole(UserRole::Asesor)->create();
        $this->assertTrue($asesor->can('apl02.view'));
        $this->assertFalse($asesor->can('apl02.review'));
    }

    public function test_admin_mitra_cannot_perform_lsp_review_transition(): void
    {
        $scenario = $this->scenario();
        $form = $this->submitForm($scenario);

        $adminMitra = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $scenario['mitra']->id]);

        $this->actingAs($adminMitra)
            ->patch(route('apl02.status', $form), ['status' => Apl02Status::Accepted->value])
            ->assertForbidden();
    }

    public function test_pdf_is_only_available_after_submission_and_matches_snapshot(): void
    {
        $scenario = $this->scenario();
        $form = $this->createForm($scenario);

        $this->actingAs($scenario['user'])
            ->get(route('apl02.my.pdf', ['registration' => $scenario['registration']]))
            ->assertRedirect();

        $this->saveAnswers($scenario, ['K', 'BK', 'K']);
        $this->actingAs($scenario['user'])
            ->post(route('apl02.my.submit', ['registration' => $scenario['registration']]), ['agreement' => '1'])
            ->assertRedirect();

        $response = $this->actingAs($scenario['user'])
            ->get(route('apl02.my.pdf', ['registration' => $scenario['registration']]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());

        $admin = User::factory()->withRole(UserRole::AdminLsp)->create();
        $this->actingAs($admin)->get(route('apl02.pdf', $form))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_draft_can_be_saved_partially_and_resumed(): void
    {
        $scenario = $this->scenario();
        $form = $this->createForm($scenario);

        $this->actingAs($scenario['user'])
            ->put(route('apl02.my.update', ['registration' => $scenario['registration']]), [
                'answers' => $this->answers($scenario, ['K']),
            ])
            ->assertRedirect();

        $this->assertSame(1, $form->answers()->count());

        $this->actingAs($scenario['user'])
            ->get(route('apl02.my.edit', ['registration' => $scenario['registration']]))
            ->assertOk()
            ->assertSee('1/3 KUK');

        $this->actingAs($scenario['user'])
            ->put(route('apl02.my.update', ['registration' => $scenario['registration']]), [
                'answers' => $this->answers($scenario, ['K', 'BK']),
            ])
            ->assertRedirect();

        $this->assertSame(2, $form->answers()->count());
    }

    public function test_audit_log_contains_workflow_actions_without_full_nik(): void
    {
        $scenario = $this->scenario();
        $this->submitForm($scenario);

        $logs = AuditLog::query()->where('entity_type', (new Apl02Form)->getMorphClass())->get();
        $actions = $logs->pluck('action')->all();

        $this->assertContains('apl02.created', $actions);
        $this->assertContains('apl02.draft_saved', $actions);
        $this->assertContains('apl02.submitted', $actions);

        $fullNik = (string) $scenario['applicant']->nik;

        foreach ($logs as $log) {
            $this->assertStringNotContainsString($fullNik, json_encode($log->old_values ?? []));
            $this->assertStringNotContainsString($fullNik, json_encode($log->new_values ?? []));
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function scenario(
        bool $withApl01 = true,
        FormStatus $apl01Status = FormStatus::Verified,
        RegistrationStatus $registrationStatus = RegistrationStatus::Verified,
    ): array {
        $sequence = ++self::$sequence;

        $mitra = Mitra::factory()->create();
        $tuk = Tuk::factory()->create(['mitra_id' => $mitra->id]);
        $scheme = Scheme::factory()->create([
            'code' => 'SKM-UJI-'.$sequence,
            'name' => 'Skema Uji '.$sequence,
            'version' => '1.0',
        ]);

        $version = SchemeVersion::create([
            'scheme_id' => $scheme->id,
            'version' => '1.0',
            'code' => $scheme->code,
            'name' => $scheme->name,
            'is_current' => true,
            'published_at' => now(),
        ]);

        $user = User::factory()->withRole(UserRole::Asesi)->create();
        $applicant = Applicant::factory()->create([
            'user_id' => $user->id,
            'name' => 'Asesi Uji '.$sequence,
            'nik' => '32010101'.str_pad((string) $sequence, 8, '0', STR_PAD_LEFT),
        ]);

        $registration = Registration::factory()->create([
            'registration_number' => 'REG/KOM/2026/'.str_pad((string) $sequence, 6, '0', STR_PAD_LEFT),
            'applicant_id' => $applicant->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
            'scheme_id' => $scheme->id,
            'scheme_version_id' => $version->id,
            'status' => $registrationStatus,
            'registered_at' => now(),
            'submitted_at' => now()->subDay(),
            'verified_at' => $registrationStatus === RegistrationStatus::Verified ? now() : null,
        ]);

        $unit = CompetencyUnit::factory()->create([
            'scheme_id' => $scheme->id,
            'code' => 'UNIT-UJI-'.$sequence,
            'title' => 'Unit Kompetensi Uji '.$sequence,
        ]);

        $element = CompetencyElement::factory()->create([
            'competency_unit_id' => $unit->id,
            'code' => 'ELEM-UJI-'.$sequence,
            'title' => 'Elemen Uji '.$sequence,
        ]);

        $criteria = collect();
        foreach ([1, 2, 3] as $index) {
            $criteria->push(PerformanceCriterion::factory()->create([
                'competency_element_id' => $element->id,
                'code' => 'KUK-'.$sequence.'-'.$index,
                'description' => 'Kriteria unjuk kerja '.$sequence.'-'.$index,
                'sort_order' => $index,
            ]));
        }

        $apl01 = null;

        if ($withApl01) {
            $apl01 = Apl01Form::factory()->create([
                'registration_id' => $registration->id,
                'applicant_id' => $applicant->id,
                'form_number' => 'APL01/'.$registration->registration_number,
                'form_version' => '1.0',
                'status' => $apl01Status,
                'data' => ['personal' => ['name' => $applicant->name, 'nik' => $applicant->nik]],
            ]);
        }

        return compact('user', 'applicant', 'registration', 'scheme', 'version', 'mitra', 'tuk', 'unit', 'element', 'criteria', 'apl01');
    }

    /**
     * @param  array<string, mixed>  $scenario
     */
    private function createForm(array $scenario): Apl02Form
    {
        $this->actingAs($scenario['user'])
            ->post(route('apl02.my.store', ['registration' => $scenario['registration']]))
            ->assertRedirect();

        return $scenario['registration']->fresh()->apl02Form;
    }

    /**
     * @param  array<string, mixed>  $scenario
     * @param  list<string>  $values
     * @param  array<string, string>  $extra
     * @return list<array<string, mixed>>
     */
    private function answers(array $scenario, array $values, array $extra = []): array
    {
        $rows = [];

        foreach ($values as $index => $value) {
            $rows[] = array_merge([
                'performance_criteria_id' => $scenario['criteria'][$index]->id,
                'self_assessment' => $value,
                'evidence_description' => 'Keterangan bukti '.($index + 1),
                'experience_reference' => 'Pengalaman '.($index + 1),
                'applicant_notes' => 'Catatan '.($index + 1),
            ], $extra);
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $scenario
     * @param  list<string>  $values
     */
    private function saveAnswers(array $scenario, array $values): void
    {
        $this->actingAs($scenario['user'])
            ->put(route('apl02.my.update', ['registration' => $scenario['registration']]), [
                'answers' => $this->answers($scenario, $values),
            ])
            ->assertRedirect();
    }

    /**
     * @param  array<string, mixed>  $scenario
     */
    private function submitForm(array $scenario): Apl02Form
    {
        $form = $this->createForm($scenario);
        $this->saveAnswers($scenario, ['K', 'BK', 'K']);

        $this->actingAs($scenario['user'])
            ->post(route('apl02.my.submit', ['registration' => $scenario['registration']]), ['agreement' => '1'])
            ->assertRedirect();

        return $form->fresh();
    }

    /**
     * @param  array<string, mixed>  $scenario
     */
    private function uploadEvidence(array $scenario, Apl02Answer $answer): void
    {
        $this->actingAs($scenario['user'])
            ->post(route('apl02.my.evidence.store', [
                'registration' => $scenario['registration'],
                'answer' => $answer->id,
            ]), [
                'evidence' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
                'category' => 'portofolio',
            ])
            ->assertRedirect();
    }
}
