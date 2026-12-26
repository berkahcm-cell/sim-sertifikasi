<?php

namespace App\Modules\CertificationAdministration\Http\Controllers;

use App\Models\User;
use App\Modules\CertificationAdministration\Services\AssessmentAdminScopeService;
use App\Modules\CertificationAdministration\Support\DocumentStatus;
use App\Modules\CertificationAdministration\Support\DocumentType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

final class DocumentController extends Controller
{
    public function index(Request $request, AssessmentAdminScopeService $scope): View
    {
        /** @var User $user */
        $user = $request->user();
        $filters = $scope->filters($user, $request->query());
        $extra = $this->extraFilters($request, $scope, $user);

        $documents = $this->documentQuery($user, $scope, $filters, $extra)
            ->with(['schedule', 'tuk', 'scheme', 'assessor', 'template', 'creator'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate((int) config('sim_serti.assessment_admin.per_page', 20))
            ->withQueryString();

        return view('certification-administration.documents.index', [
            'filters' => $filters,
            'extra' => $extra,
            'options' => $scope->options($user),
            'documents' => $documents,
            'documentTypes' => DocumentType::options(),
            'documentStatuses' => DocumentStatus::options(),
        ]);
    }

    public function show(Request $request, AssessmentAdminScopeService $scope, int $document): View
    {
        /** @var User $user */
        $user = $request->user();
        $model = $scope->document($user, $document);
        Gate::authorize('view', $model);
        $model->load(['schedule', 'tuk', 'scheme', 'assessor', 'template', 'creator', 'reviewer', 'finalizer', 'revisionOf', 'histories.actor', 'printLogs.printer']);

        return view('certification-administration.documents.show', [
            'document' => $model,
            'histories' => $model->histories,
            'printLogs' => $model->printLogs,
        ]);
    }

    public function recap(Request $request, AssessmentAdminScopeService $scope): View
    {
        /** @var User $user */
        $user = $request->user();
        $filters = $scope->filters($user, $request->query());
        $extra = $this->extraFilters($request, $scope, $user);

        $query = $this->documentQuery($user, $scope, $filters, $extra);
        $byType = (clone $query)->selectRaw('document_type, count(*) as total')->groupBy('document_type')->pluck('total', 'document_type')->all();
        $byStatus = (clone $query)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->all();
        $total = (clone $query)->count();

        return view('certification-administration.documents.recap', [
            'filters' => $filters,
            'extra' => $extra,
            'options' => $scope->options($user),
            'byType' => $byType,
            'byStatus' => $byStatus,
            'total' => $total,
            'documentTypes' => DocumentType::options(),
            'documentStatuses' => DocumentStatus::options(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  array<string, mixed>  $extra
     */
    private function documentQuery(User $user, AssessmentAdminScopeService $scope, array $filters, array $extra): Builder
    {
        $query = $scope->documents($user);
        $query = $scope->applyPeriod($query, $filters, 'created_at');

        return $query
            ->when($filters['scheme_id'] ?? null, fn (Builder $q, $id) => $q->where('scheme_id', $id))
            ->when($filters['tuk_id'] ?? null, fn (Builder $q, $id) => $q->where('tuk_id', $id))
            ->when($filters['assessor_id'] ?? null, fn (Builder $q, $id) => $q->where('assessor_id', $id))
            ->when($filters['mitra_id'] ?? null, fn (Builder $q, $id) => $q->whereHas('schedule', fn (Builder $s) => $s->where('mitra_id', $id)))
            ->when($extra['document_type'] ?? null, fn (Builder $q, $type) => $q->where('document_type', $type))
            ->when($extra['document_status'] ?? null, fn (Builder $q, $status) => $q->where('status', $status))
            ->when($extra['created_by'] ?? null, fn (Builder $q, $id) => $q->where('created_by', $id))
            ->when($extra['schedule_id'] ?? null, fn (Builder $q, $id) => $q->where('assessment_schedule_id', $id));
    }

    /** @return array<string, mixed> */
    private function extraFilters(Request $request, AssessmentAdminScopeService $scope, User $user): array
    {
        $extra = $request->validate([
            'document_type' => ['nullable', 'string', 'in:'.implode(',', DocumentType::values())],
            'document_status' => ['nullable', 'string', 'in:'.implode(',', DocumentStatus::values())],
            'created_by' => ['nullable', 'integer', 'min:1'],
            'schedule_id' => ['nullable', 'integer', 'min:1'],
        ]);

        if (! empty($extra['schedule_id'])) {
            $scope->schedule($user, (int) $extra['schedule_id']);
        }

        return $extra;
    }
}
