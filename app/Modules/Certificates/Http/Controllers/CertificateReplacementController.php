<?php

namespace App\Modules\Certificates\Http\Controllers;

use App\Models\User;
use App\Modules\Certificates\Http\Requests\ApproveCertificateReplacementRequest;
use App\Modules\Certificates\Http\Requests\RejectCertificateReplacementRequest;
use App\Modules\Certificates\Http\Requests\RequestCertificateReplacementRequest;
use App\Modules\Certificates\Services\CertificateReplacementService;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificateReplacement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;

/**
 * Pengajuan, persetujuan, dan penolakan penggantian sertifikat.
 */
class CertificateReplacementController extends Controller
{
    public function __construct(private readonly CertificateReplacementService $replacements) {}

    public function store(RequestCertificateReplacementRequest $request, Certificate $certificate): RedirectResponse
    {
        Gate::authorize('requestReplacement', $certificate);

        /** @var User $actor */
        $actor = $request->user();
        $this->replacements->request($certificate, $actor, $request, (string) $request->validated('reason'));

        return redirect()
            ->route('certificates.show', $certificate)
            ->with('success', 'Permintaan penggantian sertifikat diajukan dan menunggu persetujuan.');
    }

    public function approve(
        ApproveCertificateReplacementRequest $request,
        Certificate $certificate,
        CertificateReplacement $replacement,
    ): RedirectResponse {
        Gate::authorize('approveReplacement', $certificate);

        abort_unless((int) $replacement->certificate_id === (int) $certificate->getKey(), 404);

        /** @var User $actor */
        $actor = $request->user();
        $completed = $this->replacements->approve(
            $replacement,
            $actor,
            $request,
            $request->validated('review_notes'),
        );

        $newNumber = $completed->replacementCertificate?->certificate_number;

        return redirect()
            ->route('certificates.show', $certificate)
            ->with('success', $newNumber
                ? 'Penggantian disetujui. Sertifikat baru '.$newNumber.' telah diterbitkan.'
                : 'Penggantian sertifikat disetujui.');
    }

    public function reject(
        RejectCertificateReplacementRequest $request,
        Certificate $certificate,
        CertificateReplacement $replacement,
    ): RedirectResponse {
        Gate::authorize('approveReplacement', $certificate);

        abort_unless((int) $replacement->certificate_id === (int) $certificate->getKey(), 404);

        /** @var User $actor */
        $actor = $request->user();
        $this->replacements->reject($replacement, $actor, $request, (string) $request->validated('review_notes'));

        return redirect()
            ->route('certificates.show', $certificate)
            ->with('success', 'Permintaan penggantian sertifikat ditolak.');
    }
}
