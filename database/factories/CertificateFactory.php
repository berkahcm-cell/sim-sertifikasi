<?php

namespace Database\Factories;

use App\Enums\CertificateStatus;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificationDecision;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Certificate>
 */
class CertificateFactory extends Factory
{
    protected $model = Certificate::class;

    public function definition(): array
    {
        $decision = CertificationDecision::factory()->competent()->create();
        $decision->loadMissing('registration');
        $token = bin2hex(random_bytes(24));

        return [
            'certificate_number' => 'CERT-'.now()->format('Y').'-'.fake()->unique()->numerify('######'),
            'certification_decision_id' => $decision->id,
            'registration_id' => $decision->registration_id,
            'applicant_id' => $decision->registration->applicant_id,
            'scheme_id' => $decision->registration->scheme_id,
            'certificate_template_id' => null,
            'status' => CertificateStatus::Issued,
            'issued_at' => now(),
            'valid_from' => now()->toDateString(),
            'valid_until' => now()->addYears(3)->toDateString(),
            'verification_code' => 'VER-'.fake()->unique()->bothify('????####????'),
            'verification_token' => $token,
            'verification_url' => rtrim((string) config('app.url'), '/').'/verify/'.$token,
            'metadata' => ['source' => 'factory'],
        ];
    }
}
