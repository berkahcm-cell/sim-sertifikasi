<?php

namespace Tests\Feature\Database;

use App\Models\SystemSetting;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\SchemeManagement\Models\CompetencyElement;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\SchemeManagement\Models\PerformanceCriterion;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use App\Modules\UserManagement\Models\AssessorScheme;
use Database\Seeders\DevelopmentDataSeeder;
use Database\Seeders\SystemSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_development_seeder_is_idempotent(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(2, Mitra::count());
        $this->assertSame(2, Tuk::count());
        $this->assertSame(1, Scheme::count());
        $this->assertSame(1, CompetencyUnit::count());
        $this->assertSame(1, CompetencyElement::count());
        $this->assertSame(1, PerformanceCriterion::count());
        $this->assertSame(1, Assessor::count());
        $this->assertSame(1, AssessorScheme::count());
        $this->assertSame(7, SystemSetting::count());
    }

    public function test_every_seeded_mitra_has_exactly_one_tuk(): void
    {
        $this->seed(DevelopmentDataSeeder::class);

        Mitra::with('tuk')->each(function (Mitra $mitra): void {
            $this->assertNotNull($mitra->tuk, "Mitra {$mitra->code} tidak memiliki TUK.");
        });

        $this->assertSame(2, Mitra::has('tuk')->count());
    }

    public function test_seeder_does_not_create_default_user_account(): void
    {
        $this->seed();

        $this->assertSame(0, User::count());
        $this->assertSame(0, Applicant::count());
    }

    public function test_system_settings_are_seeded_with_identity(): void
    {
        $this->seed(SystemSettingSeeder::class);

        $this->assertDatabaseHas('system_settings', [
            'key' => 'app_name',
            'value' => 'SIM-SERTI KOMSINDO',
        ]);
        $this->assertDatabaseHas('system_settings', [
            'key' => 'default_timezone',
            'value' => 'Asia/Jakarta',
        ]);
    }
}
