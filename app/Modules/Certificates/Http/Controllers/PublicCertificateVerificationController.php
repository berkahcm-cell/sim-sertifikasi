<?php

namespace App\Modules\Certificates\Http\Controllers;

use App\Modules\Certificates\Services\CertificateVerificationService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

/**
 * Halaman verifikasi publik sertifikat. Tidak memerlukan autentikasi, dibatasi
 * rate limiter per IP, dan hanya menampilkan ringkasan minimal tanpa PII.
 */
class PublicCertificateVerificationController extends Controller
{
    public function __construct(private readonly CertificateVerificationService $verification) {}

    public function index(Request $request): View
    {
        $number = trim((string) $request->query('number', ''));
        $searched = false;
        $result = null;

        if ($number !== '' && mb_strlen($number) <= 120) {
            $searched = true;
            $result = $this->verification->verifyByNumber($number, $request);
        }

        return view('certificates.public.index', [
            'number' => $number,
            'searched' => $searched,
            'result' => $result,
        ]);
    }

    public function show(Request $request, string $token): View|Response
    {
        $result = $this->verification->verifyByToken($token, $request);

        if ($result === null) {
            return response()->view('certificates.public.invalid', [], 404);
        }

        return view('certificates.public.show', [
            'result' => $result,
        ]);
    }
}
