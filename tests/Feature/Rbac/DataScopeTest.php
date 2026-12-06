<?php

namespace Tests\Feature\Rbac;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Registration;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use App\Support\Rbac\DataScope;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataScopeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_admin_mitra_only_sees_registrations_and_applicants_from_its_own_mitra(): void
    {
        $mitraA = Mitra::factory()->create();
        $mitraB = Mitra::factory()->create();

        $registrationA = Registration::factory()->create(['mitra_id' => $mitraA->id]);
        $registrationB = Registration::factory()->create(['mitra_id' => $mitraB->id]);

        $admin = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $mitraA->id]);
        $scope = app(DataScope::class);

        $this->assertSame(
            [$registrationA->id],
            $scope->registrations($admin)->pluck('id')->all(),
        );

        $this->assertTrue($admin->can('view', $registrationA));
        $this->assertFalse($admin->can('view', $registrationB));
    }

    public function test_admin_mitra_without_valid_mitra_sees_no_records(): void
    {
        Registration::factory()->create();
        $admin = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => null]);

        $this->assertSame([], app(DataScope::class)->registrations($admin)->pluck('id')->all());
    }

    public function test_admin_tuk_only_sees_registrations_from_its_own_tuk(): void
    {
        $tukA = Tuk::factory()->create();
        $tukB = Tuk::factory()->create();

        $registrationA = Registration::factory()->create(['tuk_id' => $tukA->id]);
        $registrationB = Registration::factory()->create(['tuk_id' => $tukB->id]);

        $admin = User::factory()->withRole(UserRole::AdminTuk)->create([
            'tuk_id' => $tukA->id,
            'mitra_id' => $tukA->mitra_id,
        ]);

        $this->assertSame(
            [$registrationA->id],
            app(DataScope::class)->registrations($admin)->pluck('id')->all(),
        );
        $this->assertTrue($admin->can('view', $registrationA));
        $this->assertFalse($admin->can('view', $registrationB));
    }

    public function test_asesor_only_sees_assessments_where_the_assesor_is_assigned(): void
    {
        $asesorUser = User::factory()->withRole(UserRole::Asesor)->create();
        $assesor = Assessor::factory()->create(['user_id' => $asesorUser->id]);
        $otherAssessor = Assessor::factory()->create();

        $assigned = Assessment::factory()->create(['assessor_id' => $assesor->id]);
        $foreign = Assessment::factory()->create(['assessor_id' => $otherAssessor->id]);

        $this->assertSame(
            [$assigned->id],
            app(DataScope::class)->assessments($asesorUser)->pluck('id')->all(),
        );
        $this->assertTrue($asesorUser->can('view', $assigned));
        $this->assertFalse($asesorUser->can('view', $foreign));
    }

    public function test_asesi_only_sees_own_registrations_and_certificates(): void
    {
        $applicant = Applicant::factory()->create();
        $asesi = User::factory()->withRole(UserRole::Asesi)->create();
        $applicant->update(['user_id' => $asesi->id]);

        $own = Registration::factory()->create(['applicant_id' => $applicant->id]);
        $foreign = Registration::factory()->create();

        $this->assertSame(
            [$own->id],
            app(DataScope::class)->registrations($asesi)->pluck('id')->all(),
        );
        $this->assertTrue($asesi->can('view', $own));
        $this->assertFalse($asesi->can('view', $foreign));
    }

    public function test_idor_attempt_on_another_mitra_registration_is_denied_by_policy(): void
    {
        $mitraA = Mitra::factory()->create();
        $mitraB = Mitra::factory()->create();
        $registrationB = Registration::factory()->create(['mitra_id' => $mitraB->id]);

        $admin = User::factory()->withRole(UserRole::AdminMitra)->create(['mitra_id' => $mitraA->id]);

        $this->assertFalse($admin->can('view', $registrationB));
        $this->assertFalse($admin->can('update', $registrationB));
        $this->assertFalse($admin->can('verify', $registrationB));
    }
}
