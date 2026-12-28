<?php

namespace App\Modules\PublicPortal\Http\Controllers\Public;

use App\Modules\Certificates\Services\CertificateVerificationService;
use App\Modules\PublicPortal\Services\PublicPortalService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

/**
 * Halaman Cek Sertifikat portal publik. Memakai ulang layanan verifikasi
 * sertifikat modul Certificates tanpa menduplikasi data atau logika status.
 */
class CertificateVerificationController extends Controller
{
    public function __construct(
        private readonly CertificateVerificationService $verification,
        private readonly PublicPortalService $portal,
    ) {}

    public function index(Request $request): View
    {
        $rawNumber = trim((string) $request->query('number', ''));
        $number = mb_substr($rawNumber, 0, 120);
        $searched = false;
        $result = null;

        if ($number !== '') {
            $searched = true;
            $raw = mb_strlen($rawNumber) <= 120
                ? $this->verification->verifyByNumber($number, $request)
                : null;
            $result = $this->portalResult($raw);
        }

        return view('public-portal.certificates.index', [
            'identity' => $this->portal->identity(),
            'number' => $number,
            'searched' => $searched,
            'result' => $result,
        ]);
    }

    public function show(Request $request, string $token): View|Response
    {
        $raw = $this->verification->verifyByToken($token, $request);
        $result = $this->portalResult($raw);

        return response()->view('public-portal.certificates.show', [
            'identity' => $this->portal->identity(),
            'result' => $result,
            'found' => $result !== null,
        ], $result === null ? 404 : 200);
    }

    /** @param array<string, mixed>|null $result @return array<string, mixed>|null */
    private function portalResult(?array $result): ?array
    {
        if ($result === null) {
            return null;
        }

        $status = (string) ($result['effective_status'] ?? '');
        [$label, $badge] = match ($status) {
            'issued', 'active' => ['Valid / Aktif', 'success'],
            'expired' => ['Kedaluwarsa', 'dark'],
            'suspended' => ['Ditangguhkan', 'warning'],
            'revoked' => ['Dicabut', 'danger'],
            'replaced' => ['Digantikan', 'secondary'],
            'not_issued' => ['Belum Diterbitkan', 'secondary'],
            default => ['Tidak ditemukan', 'secondary'],
        };

        return [
            ...$result,
            'portal_status' => $label,
            'portal_badge' => $badge,
        ];
    }
}
