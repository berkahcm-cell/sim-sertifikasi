<?php

namespace Tests\Feature\PublicPortal;

use App\Enums\CertificateStatus;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificateVerification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicCertificatePortalTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        config(['sim_serti.certificate_verification_rate_limit' => 30]);

        parent::tearDown();
    }

    public function test_manual_verification_shows_all_effective_statuses_and_never_marks_invalid_as_valid(): void
    {
        $active = Certificate::factory()->create([
            'status' => CertificateStatus::Active,
            'valid_until' => now()->addYear()->toDateString(),
        ]);
        $expired = Certificate::factory()->create([
            'status' => CertificateStatus::Issued,
            'valid_until' => now()->subDay()->toDateString(),
        ]);
        $suspended = Certificate::factory()->create([
            'status' => CertificateStatus::Suspended,
            'valid_until' => now()->addYear()->toDateString(),
            'suspended_at' => now()->subDay(),
            'suspension_reason' => 'Peninjauan mutu.',
        ]);
        $revoked = Certificate::factory()->create([
            'status' => CertificateStatus::Revoked,
            'valid_until' => now()->addYear()->toDateString(),
            'revoked_at' => now()->subDay(),
            'revocation_reason' => 'Pelanggaran.',
        ]);
        $notIssued = Certificate::factory()->create([
            'status' => CertificateStatus::NotIssued,
        ]);

        $this->get(route('public.certificates.index', ['number' => $active->certificate_number]))
            ->assertOk()
            ->assertSee($active->certificate_number)
            ->assertSee('Valid / Aktif')
            ->assertSee('valid / aktif');

        foreach ([
            [$expired, 'Kedaluwarsa'],
            [$suspended, 'Ditangguhkan'],
            [$revoked, 'Dicabut'],
            [$notIssued, 'Belum Diterbitkan'],
        ] as [$certificate, $label]) {
            $this->get(route('public.certificates.index', ['number' => $certificate->certificate_number]))
                ->assertOk()
                ->assertSee($certificate->certificate_number)
                ->assertSee($label)
                ->assertSee('tidak valid')
                ->assertDontSee('Sertifikat ini <strong>valid / aktif</strong>', false);
        }

        $this->get(route('public.certificates.index', ['number' => 'NOMOR-TIDAK-ADA-999']))
            ->assertOk()
            ->assertSee('Tidak ditemukan')
            ->assertSee('NOMOR-TIDAK-ADA-999');
    }

    public function test_manual_verification_displays_minimal_summary_with_issuer_masked_holder_and_hashed_log(): void
    {
        $certificate = Certificate::factory()->create([
            'status' => CertificateStatus::Issued,
            'valid_until' => now()->addYear()->toDateString(),
        ]);
        $certificate->load('applicant', 'scheme');
        $certificate->applicant->forceFill([
            'name' => 'Budi Rahasia',
            'nik' => '3201234567890001',
            'email' => 'budi.rahasia@example.test',
        ])->save();

        $this->get(route('public.certificates.index', ['number' => $certificate->certificate_number]))
            ->assertOk()
            ->assertSee($certificate->certificate_number)
            ->assertSee('B*** R***')
            ->assertSee($certificate->scheme->name)
            ->assertSee('LSP Komsindo')
            ->assertSee($certificate->issued_at->format('Y-m-d'))
            ->assertSee($certificate->valid_until->format('Y-m-d'))
            ->assertDontSee('Budi Rahasia')
            ->assertDontSee('3201234567890001')
            ->assertDontSee('budi.rahasia@example.test');

        $expectedHash = hash('sha256', $certificate->certificate_number.'|'.config('app.key'));
        $this->assertDatabaseHas('certificate_verifications', [
            'certificate_id' => $certificate->id,
            'verification_code' => $expectedHash,
            'result' => 'issued',
        ]);
        $this->assertDatabaseMissing('certificate_verifications', [
            'verification_code' => $certificate->certificate_number,
        ]);
        $this->assertDatabaseCount('certificate_verifications', 1);

        // Nomor yang tidak dikenal tidak dicatat dan tidak membocorkan data.
        $this->get(route('public.certificates.index', ['number' => 'TIDAK-DIKENAL-123']))
            ->assertOk()
            ->assertSee('Tidak ditemukan');
        $this->assertDatabaseCount('certificate_verifications', 1);
    }

    public function test_token_qr_verification_reuses_service_and_supports_existing_verify_routes(): void
    {
        $certificate = Certificate::factory()->create([
            'status' => CertificateStatus::Active,
            'valid_until' => now()->addYear()->toDateString(),
        ]);
        $certificate->load('applicant', 'scheme');
        $token = (string) $certificate->verification_token;
        $this->assertNotSame('', $token);

        $this->get(route('public.certificates.show', ['token' => $token]))
            ->assertOk()
            ->assertSee($certificate->certificate_number)
            ->assertSee('Valid / Aktif')
            ->assertSee($certificate->scheme->name)
            ->assertDontSee($certificate->applicant->name);

        $expectedHash = hash('sha256', $token.'|'.config('app.key'));
        $this->assertDatabaseHas('certificate_verifications', [
            'certificate_id' => $certificate->id,
            'verification_code' => $expectedHash,
            'result' => 'active',
        ]);
        $this->assertDatabaseMissing('certificate_verifications', [
            'verification_code' => $token,
        ]);

        // Route /verify lama tetap berfungsi.
        $this->get(route('verify.show', ['token' => $token]))
            ->assertOk()
            ->assertSee($certificate->certificate_number);
        $this->get(route('verify.index', ['number' => $certificate->certificate_number]))
            ->assertOk()
            ->assertSee($certificate->certificate_number);

        // Token tidak valid / tidak dikenal mengembalikan 404 tanpa log.
        $before = CertificateVerification::query()->count();
        $this->get(route('public.certificates.show', ['token' => 'token-tidak-dikenal-1234567890']))
            ->assertNotFound()
            ->assertSee('Tidak ditemukan');
        $this->assertSame($before, CertificateVerification::query()->count());
    }

    public function test_revoked_and_suspended_token_results_are_never_considered_valid(): void
    {
        $revoked = Certificate::factory()->create([
            'status' => CertificateStatus::Revoked,
            'revoked_at' => now()->subDay(),
            'revocation_reason' => 'Pencabutan uji.',
        ]);
        $suspended = Certificate::factory()->create([
            'status' => CertificateStatus::Suspended,
            'suspended_at' => now()->subDay(),
            'suspension_reason' => 'Penangguhan uji.',
        ]);

        $this->get(route('public.certificates.show', ['token' => $revoked->verification_token]))
            ->assertOk()
            ->assertSee('Dicabut')
            ->assertSee('tidak valid')
            ->assertDontSee('valid / aktif');

        $this->get(route('public.certificates.show', ['token' => $suspended->verification_token]))
            ->assertOk()
            ->assertSee('Ditangguhkan')
            ->assertSee('tidak valid')
            ->assertDontSee('valid / aktif');
    }

    public function test_certificate_verification_is_rate_limited_per_ip(): void
    {
        config(['sim_serti.certificate_verification_rate_limit' => 2]);

        $certificate = Certificate::factory()->create([
            'status' => CertificateStatus::Active,
            'valid_until' => now()->addYear()->toDateString(),
        ]);
        $url = route('public.certificates.index', ['number' => $certificate->certificate_number]);

        $this->get($url)->assertOk();
        $this->get($url)->assertOk();
        $this->get($url)->assertStatus(429);

        $this->assertDatabaseCount('certificate_verifications', 2);

        // Route token QR juga berada di bawah throttle yang sama.
        $tokenUrl = route('public.certificates.show', ['token' => $certificate->verification_token]);
        $this->get($tokenUrl)->assertStatus(429);
        $this->assertDatabaseCount('certificate_verifications', 2);
    }
}
