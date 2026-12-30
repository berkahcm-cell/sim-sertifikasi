<?php

namespace Tests\Feature\WhatsAppNotification;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Registration;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class WhatsAppNotificationTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function adminLsp(array $attributes = []): User
    {
        return User::factory()->withRole(UserRole::AdminLsp)->create(array_merge([
            'name' => 'Admin LSP Notifikasi',
            'email' => 'admin.lsp.wa@example.test',
            'phone' => '081234567890',
        ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function superadmin(array $attributes = []): User
    {
        return User::factory()->withRole(UserRole::Superadmin)->create(array_merge([
            'name' => 'Superadmin Notifikasi',
            'email' => 'superadmin.wa@example.test',
            'phone' => '081234567891',
        ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{user: User, assessor: Assessor}
     */
    protected function assessor(array $attributes = [], array $assessorAttributes = [], ?Mitra $mitra = null): array
    {
        $user = User::factory()->withRole(UserRole::Asesor)->create(array_merge([
            'name' => 'Asesor Notifikasi',
            'email' => 'asesor.wa.'.bin2hex(random_bytes(3)).'@example.test',
            'phone' => '089999999999',
        ], $attributes));

        $assessor = Assessor::factory()->create(array_merge([
            'user_id' => $user->id,
            'mitra_id' => ($mitra ?? Mitra::factory()->create())->id,
            'name' => 'Asesor Profil DB',
            'phone' => '081111111111',
            'status' => \App\Enums\AssessorStatus::Active,
            'is_active' => true,
        ], $assessorAttributes));

        return ['user' => $user, 'assessor' => $assessor];
    }

    /**
     * @param  array<string, mixed>  $registrationAttributes
     * @param  array<string, mixed>  $applicantAttributes
     * @return array{registration: Registration, applicant: Applicant, scheme: Scheme, mitra: Mitra, tuk: Tuk}
     */
    protected function registration(array $registrationAttributes = [], array $applicantAttributes = []): array
    {
        $applicant = Applicant::factory()->create(array_merge([
            'name' => 'Asesi Uji',
            'phone' => '081298765432',
            'whatsapp' => null,
        ], $applicantAttributes));

        $scheme = Scheme::factory()->create(['name' => 'Skema Uji WhatsApp']);
        $mitra = Mitra::factory()->create([
            'name' => 'Mitra Uji WhatsApp',
            'status' => \App\Enums\MitraStatus::Active,
            'is_active' => true,
        ]);
        $tuk = Tuk::factory()->create([
            'mitra_id' => $mitra->id,
            'name' => 'TUK Uji WhatsApp',
            'status' => \App\Enums\TukStatus::Active,
            'is_active' => true,
        ]);

        $registration = Registration::factory()->verified()->create(array_merge([
            'registration_number' => 'REG-WA-'.bin2hex(random_bytes(3)),
            'applicant_id' => $applicant->id,
            'scheme_id' => $scheme->id,
            'mitra_id' => $mitra->id,
            'tuk_id' => $tuk->id,
        ], $registrationAttributes));

        return compact('registration', 'applicant', 'scheme', 'mitra', 'tuk');
    }
}
