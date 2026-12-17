<?php

namespace App\Policies;

use App\Enums\CertificationDecisionStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\Certification\Models\CertificationDecision;
use App\Support\Rbac\DataScope;

class CertificationDecisionPolicy
{
    public function __construct(private readonly DataScope $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('certification-decision.view');
    }

    public function view(User $user, CertificationDecision $decision): bool
    {
        return $this->viewAny($user) && $this->inScope($user, $decision);
    }

    public function create(User $user): bool
    {
        return $user->can('certification-decision.create');
    }

    public function update(User $user, CertificationDecision $decision): bool
    {
        return $user->can('certification-decision.manage')
            && $this->inScope($user, $decision)
            && ! $decision->isFinal();
    }

    public function assign(User $user, CertificationDecision $decision): bool
    {
        return $user->can('certification-decision.assign')
            && $this->inScope($user, $decision)
            && ! $decision->isFinal()
            && ($decision->decision_status?->acceptsAssignment() ?? false);
    }

    public function startReview(User $user, CertificationDecision $decision): bool
    {
        return $user->can('certification-decision.review')
            && $this->inScope($user, $decision)
            && $decision->decision_status === CertificationDecisionStatus::PendingReview
            && (int) $decision->assigned_decider_id === (int) $user->getKey();
    }

    public function approve(User $user, CertificationDecision $decision): bool
    {
        return $user->can('certification-decision.review')
            && $this->inScope($user, $decision)
            && in_array($decision->decision_status, [
                CertificationDecisionStatus::PendingReview,
                CertificationDecisionStatus::UnderReview,
            ], true);
    }

    public function decide(User $user, CertificationDecision $decision): bool
    {
        return $user->can('certification-decision.decide')
            && $this->inScope($user, $decision)
            && $decision->decision_status === CertificationDecisionStatus::UnderReview
            && (int) $decision->assigned_decider_id === (int) $user->getKey();
    }

    public function returnDecision(User $user, CertificationDecision $decision): bool
    {
        return $user->can('certification-decision.return')
            && $this->inScope($user, $decision)
            && in_array($decision->decision_status, [
                CertificationDecisionStatus::PendingReview,
                CertificationDecisionStatus::UnderReview,
            ], true);
    }

    public function defer(User $user, CertificationDecision $decision): bool
    {
        return $user->can('certification-decision.defer')
            && $this->inScope($user, $decision)
            && ! $decision->isFinal()
            && ($decision->decision_status?->isInProcess() ?? false);
    }

    public function cancel(User $user, CertificationDecision $decision): bool
    {
        return $user->can('certification-decision.cancel')
            && $this->inScope($user, $decision)
            && ! $decision->isFinal()
            && $decision->decision_status !== CertificationDecisionStatus::Cancelled;
    }

    public function correct(User $user, CertificationDecision $decision): bool
    {
        return $user->can('certification-decision.correct')
            && $this->inScope($user, $decision)
            && (bool) config('sim_serti.certification_decision_allow_correction_after_final', true)
            && $decision->is_current
            && $decision->canBeCorrected();
    }

    public function print(User $user, CertificationDecision $decision): bool
    {
        return $user->can('certification-decision.print')
            && $this->inScope($user, $decision);
    }

    public function export(User $user): bool
    {
        return $user->can('certification-decision.export');
    }

    public function viewHistory(User $user, CertificationDecision $decision): bool
    {
        return $user->can('certification-decision.view-history')
            && $this->inScope($user, $decision)
            && ! $user->hasRole(UserRole::Asesi->value);
    }

    public function viewInternalNotes(User $user, CertificationDecision $decision): bool
    {
        return $user->can('certification-decision.view-internal-notes')
            && $this->inScope($user, $decision)
            && ! $user->hasRole(UserRole::Asesi->value);
    }

    public function manageDocuments(User $user, CertificationDecision $decision): bool
    {
        return $user->can('certification-decision.manage-documents')
            && $this->inScope($user, $decision);
    }

    public function downloadAttachment(User $user, CertificationDecision $decision): bool
    {
        return $this->view($user, $decision)
            && ! $user->hasRole(UserRole::Asesi->value);
    }

    private function inScope(User $user, CertificationDecision $decision): bool
    {
        return $this->scope->certificationDecisions($user)
            ->whereKey($decision->getKey())
            ->exists();
    }
}
