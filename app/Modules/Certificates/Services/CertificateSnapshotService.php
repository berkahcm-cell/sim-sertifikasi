<?php

namespace App\Modules\Certificates\Services;

use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificateSetting;
use App\Modules\Certification\Models\CertificateTemplate;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\Registration\Models\Registration;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\SchemeManagement\Models\SchemeVersion;
use Illuminate\Support\Carbon;

/**
 * Membangun snapshot data sertifikat yang dibekukan saat penerbitan.
 *
 * PDF dan halaman cetak selalu dibaca dari snapshot ini, bukan dari data
 * master yang dapat berubah kemudian. Isi snapshot tidak boleh ditimpa
 * setelah tersimpan; kolom `certificates.snapshot` dilindungi model.
 */
class CertificateSnapshotService
{
    public function __construct(private readonly CertificateSettingService $settings) {}

    /**
     * @return array<string, mixed>
     */
    public function build(
        Certificate $certificate,
        ?CertificateTemplate $template = null,
        ?CertificateSetting $settings = null,
    ): array {
        $certificate->loadMissing([
            'applicant',
            'scheme',
            'registration.schemeVersion',
            'decision.decider',
            'decision.applicant',
            'decision.scheme',
            'decision.schemeVersion',
            'decision.mitra',
            'decision.tuk',
            'template',
            'issuer',
            'replacementOf',
        ]);

        $settings ??= $this->settings->current();
        $template ??= $this->templateFor($certificate, $settings);

        /** @var Registration|null $registration */
        $registration = $certificate->registration;
        /** @var CertificationDecision|null $decision */
        $decision = $certificate->decision;
        /** @var SchemeVersion|null $schemeVersion */
        $schemeVersion = $decision?->schemeVersion ?? $registration?->schemeVersion;
        /** @var Scheme|null $scheme */
        $scheme = $certificate->scheme ?? $decision?->scheme ?? $registration?->scheme;
        $applicant = $certificate->applicant ?? $decision?->applicant ?? $registration?->applicant;
        $mitra = $decision?->mitra ?? $registration?->mitra;
        $tuk = $decision?->tuk ?? $registration?->tuk;

        return [
            'version' => '1.0',
            'generated_at' => now('Asia/Jakarta')->toIso8601String(),
            'organization' => [
                'name' => (string) $settings->organization_name,
                'address' => $settings->organization_address,
                'contact' => $settings->organization_contact,
                'website' => $settings->organization_website,
                'code' => (string) $settings->organization_code,
            ],
            'certificate' => [
                'number' => (string) $certificate->certificate_number,
                'issued_at' => $this->dateTime($certificate->issued_at),
                'valid_from' => $this->date($certificate->valid_from),
                'valid_until' => $this->date($certificate->valid_until),
                'verification_url' => $certificate->verification_url,
            ],
            'holder' => [
                'applicant_number' => $applicant?->applicant_number,
                'name' => $applicant?->name,
                'nik' => $applicant?->nik,
                'birth_place' => $applicant?->birth_place,
                'birth_date' => $this->date($applicant?->birth_date),
                'address' => $applicant?->address,
                'email' => $applicant?->email,
                'phone' => $applicant?->phone,
            ],
            'scheme' => [
                'code' => $scheme?->code,
                'name' => $scheme?->name,
                'type' => $scheme?->type,
                'version' => $schemeVersion?->version,
                'version_number' => $schemeVersion?->code,
                'description' => $scheme?->description,
            ],
            'registration' => [
                'number' => $registration?->registration_number,
            ],
            'decision' => [
                'number' => $decision?->decision_number,
                'version_number' => $decision?->version_number,
                'decided_at' => $this->dateTime($decision?->decided_at),
                'decider_name' => $decision?->decider?->name ?? $decision?->decided_by_name,
            ],
            'mitra' => [
                'code' => $mitra?->code,
                'name' => $mitra?->name,
            ],
            'tuk' => [
                'code' => $tuk?->code,
                'name' => $tuk?->name,
            ],
            'template' => [
                'id' => $template?->getKey(),
                'code' => $template?->code ?? 'DEFAULT',
                'name' => $template?->name ?? 'Template Sertifikat Default',
                'version' => $template?->version ?? '1.0',
                'label' => $template?->label ?: (string) config('sim_serti.certificate_pdf_label', 'DRAFT TEMPLATE'),
                'paper_size' => $template?->paper_size ?: (string) config('sim_serti.certificate_pdf_paper_size', 'A4'),
                'orientation' => $template?->orientation ?: (string) config('sim_serti.certificate_pdf_orientation', 'portrait'),
                'background_path' => $template?->background_path,
            ],
            'issuance' => [
                'issued_by' => $certificate->issuer?->name,
                'issued_by_id' => $certificate->issued_by,
                'issued_at' => $this->dateTime($certificate->issued_at),
                'replacement_of_certificate_id' => $certificate->replacement_of_certificate_id,
                'replacement_of_number' => $certificate->replacementOf?->certificate_number,
            ],
        ];
    }

    /**
     * Snapshot lama (sebelum Sprint 20) dibuat sekali dari data yang ada saat
     * pertama kali PDF atau cetak dibutuhkan.
     */
    public function snapshotFor(Certificate $certificate, ?CertificateTemplate $template = null): array
    {
        if (is_array($certificate->snapshot) && $certificate->snapshot !== []) {
            return $certificate->snapshot;
        }

        return $this->build($certificate, $template);
    }

    private function templateFor(Certificate $certificate, CertificateSetting $settings): ?CertificateTemplate
    {
        if ($certificate->template) {
            return $certificate->template;
        }

        if ($settings->default_template_id) {
            $template = CertificateTemplate::query()
                ->whereKey($settings->default_template_id)
                ->where('is_active', true)
                ->first();

            if ($template) {
                return $template;
            }
        }

        return CertificateTemplate::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();
    }

    private function date(mixed $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        return $value instanceof Carbon
            ? $value->format('Y-m-d')
            : Carbon::parse((string) $value)->format('Y-m-d');
    }

    private function dateTime(mixed $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        return $value instanceof Carbon
            ? $value->timezone('Asia/Jakarta')->format('Y-m-d H:i:s')
            : Carbon::parse((string) $value)->timezone('Asia/Jakarta')->format('Y-m-d H:i:s');
    }
}
