<?php

namespace App\Modules\CertificationAdministration\Policies;

use App\Models\User;
use App\Modules\CertificationAdministration\Models\AssessmentAdminDocument;
use App\Modules\CertificationAdministration\Services\AssessmentAdminScopeService;
use App\Modules\CertificationAdministration\Support\DocumentType;

/**
 * Otorisasi dokumen administrasi: izin sesuai jenis dokumen dan scoping
 * baris (TUK sendiri / penugasan asesor sah) mencegah akses lintas TUK.
 */
final class AssessmentAdminDocumentPolicy
{
    public function __construct(private readonly AssessmentAdminScopeService $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('assessment-admin.document-history.view');
    }

    public function view(User $user, AssessmentAdminDocument $document): bool
    {
        return $user->can('assessment-admin.document-history.view') && $this->accessible($user, $document);
    }

    public function viewHistory(User $user, AssessmentAdminDocument $document): bool
    {
        return $this->view($user, $document);
    }

    public function print(User $user, AssessmentAdminDocument $document): bool
    {
        $permission = $this->printPermission((string) $document->document_type);

        return ($permission !== null && $user->can($permission)) && $this->accessible($user, $document);
    }

    private function accessible(User $user, AssessmentAdminDocument $document): bool
    {
        return $this->scope->documents($user)->whereKey($document->getKey())->exists();
    }

    private function printPermission(string $type): ?string
    {
        return match (DocumentType::tryFrom($type)) {
            DocumentType::AttendanceApplicant => 'assessment-admin.attendance.applicant.print',
            DocumentType::AttendanceAssessor => 'assessment-admin.attendance.assessor.print',
            DocumentType::AssignmentLetter => 'assessment-admin.assignment-letter.print',
            DocumentType::Preparation => 'assessment-admin.preparation-documents.print',
            DocumentType::Forms => 'assessment-admin.forms.print',
            DocumentType::Minutes => 'assessment-admin.minutes.print',
            DocumentType::Results => 'assessment-admin.results.print',
            DocumentType::Recommendation => 'assessment-admin.recommendations.print',
            DocumentType::Decisions => 'assessment-admin.decisions.print',
            default => null,
        };
    }
}
