<?php

namespace App\Modules\CertificationAdministration\Http\Controllers;

use App\Enums\AssessmentResultStatus;
use App\Models\User;
use App\Modules\CertificationAdministration\Services\AssessmentAdminScopeService;
use App\Modules\CertificationAdministration\Services\PrintDocumentService;
use App\Modules\CertificationAdministration\Services\ResultDocumentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class ResultController extends Controller
{
    public function index(Request $request, AssessmentAdminScopeService $scope): View
    {
        /** @var User $user */
        $user = $request->user();
        $filters = $scope->filters($user, $request->query());
        $extra = $request->validate([
            'result_status' => ['nullable', 'string', 'in:'.implode(',', AssessmentResultStatus::values())],
            'schedule_id' => ['nullable', 'integer', 'min:1'],
        ]);
        if (! empty($extra['schedule_id'])) {
            $scope->schedule($user, (int) $extra['schedule_id']);
        }

        $results = $scope->dataScope()->assessmentResults($user)
            ->with(['execution.schedule.tuk', 'execution.applicant', 'registration.applicant', 'scheme', 'schemeVersion', 'leadAssessor.user'])
            ->whereHas('execution.schedule', fn (Builder $q) => $scope->applyScheduleFilters($q, $filters))
            ->when($extra['result_status'] ?? null, fn (Builder $q, $status) => $q->where('result_status', $status))
            ->when($extra['schedule_id'] ?? null, fn (Builder $q, $id) => $q->whereHas('execution', fn (Builder $e) => $e->where('assessment_schedule_id', $id)))
            ->orderByDesc('id')
            ->paginate((int) config('sim_serti.assessment_admin.per_page', 20))
            ->withQueryString();

        return view('certification-administration.results.index', [
            'filters' => $filters,
            'extra' => $extra,
            'options' => $scope->options($user),
            'results' => $results,
            'statusOptions' => AssessmentResultStatus::options(),
        ]);
    }

    public function show(Request $request, AssessmentAdminScopeService $scope, ResultDocumentService $results, PrintDocumentService $print, int $result): View
    {
        /** @var User $user */
        $user = $request->user();
        $model = $scope->result($user, $result);
        $document = $results->ensureDocument($user, $model);

        return $print->view([
            ...$results->presentData($model, $document),
            'preview' => true,
        ]);
    }

    public function print(Request $request, AssessmentAdminScopeService $scope, ResultDocumentService $results, PrintDocumentService $print, int $result): View
    {
        /** @var User $user */
        $user = $request->user();
        $model = $scope->result($user, $result);
        $document = $results->ensureDocument($user, $model);
        $document = $results->recordPrint($document, $user, $request, 'html');

        return $print->view([
            ...$results->presentData($model, $document),
            'autoPrint' => true,
        ]);
    }

    public function pdf(Request $request, AssessmentAdminScopeService $scope, ResultDocumentService $results, PrintDocumentService $print, int $result): Response
    {
        /** @var User $user */
        $user = $request->user();
        $model = $scope->result($user, $result);
        $document = $results->ensureDocument($user, $model);
        $document = $results->recordPrint($document, $user, $request, 'pdf');
        $data = $results->presentData($model, $document);

        return $print->pdf($data, $data['filename']);
    }

    public function docx(Request $request, AssessmentAdminScopeService $scope, ResultDocumentService $results, PrintDocumentService $print, int $result): Response
    {
        /** @var User $user */
        $user = $request->user();
        $model = $scope->result($user, $result);
        $document = $results->ensureDocument($user, $model);
        $document = $results->recordPrint($document, $user, $request, 'docx');
        $data = $results->presentData($model, $document);

        return $print->docx($data, $data['filename']);
    }

    public function recap(Request $request, AssessmentAdminScopeService $scope, ResultDocumentService $results): View
    {
        /** @var User $user */
        $user = $request->user();
        $filters = $this->recapFilters($request, $scope, $user);
        $rows = $results->recapRows($user, $filters);

        return view('certification-administration.results.recap', [
            'filters' => $filters,
            'options' => $scope->options($user),
            'rows' => $rows,
        ]);
    }

    public function recapPrint(Request $request, AssessmentAdminScopeService $scope, ResultDocumentService $results, PrintDocumentService $print): View
    {
        /** @var User $user */
        $user = $request->user();
        $filters = $this->recapFilters($request, $scope, $user);
        $document = $results->ensureRecapDocument($user, $filters);
        $document = $results->recordPrint($document, $user, $request, 'html');
        $rows = $results->recapRows($user, $filters);

        return $print->view([
            ...$results->recapPresentData($document, $rows),
            'autoPrint' => true,
        ]);
    }

    public function recapPdf(Request $request, AssessmentAdminScopeService $scope, ResultDocumentService $results, PrintDocumentService $print): Response
    {
        /** @var User $user */
        $user = $request->user();
        $filters = $this->recapFilters($request, $scope, $user);
        $document = $results->ensureRecapDocument($user, $filters);
        $document = $results->recordPrint($document, $user, $request, 'pdf');
        $rows = $results->recapRows($user, $filters);
        $data = $results->recapPresentData($document, $rows);

        return $print->pdf($data, $data['filename']);
    }

    public function recapDocx(Request $request, AssessmentAdminScopeService $scope, ResultDocumentService $results, PrintDocumentService $print): Response
    {
        /** @var User $user */
        $user = $request->user();
        $filters = $this->recapFilters($request, $scope, $user);
        $document = $results->ensureRecapDocument($user, $filters);
        $document = $results->recordPrint($document, $user, $request, 'docx');
        $rows = $results->recapRows($user, $filters);
        $data = $results->recapPresentData($document, $rows);

        return $print->docx($data, $data['filename']);
    }

    /**
     * @return array<string, mixed>
     */
    private function recapFilters(Request $request, AssessmentAdminScopeService $scope, User $user): array
    {
        $filters = $scope->filters($user, $request->query());
        $extra = $request->validate(['schedule_id' => ['nullable', 'integer', 'min:1']]);

        if (! empty($extra['schedule_id'])) {
            $scope->schedule($user, (int) $extra['schedule_id']);
            $filters['schedule_id'] = (int) $extra['schedule_id'];
        }

        return array_filter($filters, static fn ($value): bool => $value !== null && $value !== '');
    }
}
