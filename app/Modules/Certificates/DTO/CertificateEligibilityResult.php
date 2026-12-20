<?php

namespace App\Modules\Certificates\DTO;

use App\Enums\CertificateEligibilityStatus;

/**
 * Hasil evaluasi 12 pemeriksaan kelayakan penerbitan sertifikat.
 */
final readonly class CertificateEligibilityResult
{
    /**
     * @param  list<array{key: string, label: string, status: CertificateEligibilityStatus, message: string}>  $checks
     * @param  list<string>  $reasons
     */
    public function __construct(
        public bool $eligible,
        public int $passed,
        public int $total,
        public array $checks,
        public array $reasons,
    ) {}

    /**
     * Bentuk array yang aman ditampilkan atau dikirim ke JSON.
     *
     * @return array{
     *     eligible: bool,
     *     passed: int,
     *     total: int,
     *     checks: list<array{key: string, label: string, status: string, message: string}>,
     *     reasons: list<string>
     * }
     */
    public function toArray(): array
    {
        return [
            'eligible' => $this->eligible,
            'passed' => $this->passed,
            'total' => $this->total,
            'checks' => array_map(static fn (array $check): array => [
                'key' => $check['key'],
                'label' => $check['label'],
                'status' => $check['status']->value,
                'message' => $check['message'],
            ], $this->checks),
            'reasons' => $this->reasons,
        ];
    }
}
