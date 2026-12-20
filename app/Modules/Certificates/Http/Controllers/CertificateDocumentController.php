<?php

namespace App\Modules\Certificates\Http\Controllers;

use App\Models\User;
use App\Modules\Certificates\Services\CertificatePdfService;
use App\Modules\Certificates\Services\CertificateQrService;
use App\Modules\Certificates\Services\CertificateVerificationService;
use App\Modules\Certification\Models\Certificate;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Pratinjau cetak dan unduhan PDF sertifikat immutable.
 *
 * Pratinjau memakai snapshot yang sama dengan PDF; unduhan selalu mengambil
 * berkas yang sudah dikunci dengan hash, bukan membuat ulang dokumen.
 */
class CertificateDocumentController extends Controller
{
    public function __construct(
        private readonly CertificatePdfService $pdf,
        private readonly CertificateQrService $qr,
        private readonly CertificateVerificationService $verification,
    ) {}

    public function print(Request $request, Certificate $certificate): View
    {
        Gate::authorize('print', $certificate);

        /** @var User $actor */
        $actor = $request->user();
        $certificate = $this->pdf->ensureSnapshot($certificate, $actor, $request);
        $certificate->loadMissing(['applicant', 'scheme', 'decision.decider']);

        return view('certificates.print', [
            'certificate' => $certificate,
            'snapshot' => $certificate->snapshot,
            'qrDataUri' => $this->qr->dataUriFor($certificate),
            'effectiveStatus' => $this->verification->effectiveStatus($certificate),
            'printedAt' => now('Asia/Jakarta'),
        ]);
    }

    public function download(Request $request, Certificate $certificate): Response
    {
        Gate::authorize('download', $certificate);

        /** @var User $actor */
        $actor = $request->user();
        $certificate = $this->pdf->generate($certificate, $actor, $request);

        abort_if(blank($certificate->file_path), 404);

        $disk = Storage::disk('local');

        abort_unless($disk->exists((string) $certificate->file_path), 404);

        $bytes = (string) $disk->get((string) $certificate->file_path);
        $hash = hash('sha256', $bytes);

        abort_unless(hash_equals((string) $certificate->pdf_hash, $hash), 409, 'Integritas berkas PDF sertifikat tidak cocok.');

        $filename = 'sertifikat-'.preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $certificate->certificate_number).'.pdf';

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Content-Length' => (string) strlen($bytes),
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
