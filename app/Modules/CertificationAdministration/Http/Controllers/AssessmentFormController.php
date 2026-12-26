<?php

namespace App\Modules\CertificationAdministration\Http\Controllers;

use App\Models\User;
use App\Modules\AssessmentExecution\Models\AssessmentExecutionInstrument;
use App\Modules\CertificationAdministration\Services\AssessmentAdminScopeService;
use App\Modules\CertificationAdministration\Services\AssessmentFormService;
use App\Modules\CertificationAdministration\Services\PrintDocumentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class AssessmentFormController extends Controller
{
    public function index(Request $request, AssessmentAdminScopeService $scope, AssessmentFormService $forms): View
    {
        /** @var User $user */
        $user = $request->user();
        $filters = $scope->filters($user, $request->query());
        $extra = $request->validate([
            'form_type' => ['nullable', 'string', 'in:'.implode(',', array_keys($forms->formTypes()))],
        ]);

        $items = AssessmentExecutionInstrument::query()
            ->whereHas('execution', fn (Builder $q) => $q->whereIn('assessment_schedule_id', $scope->schedules($user)->select('id')))
            ->whereHas('execution.schedule', fn (Builder $q) => $scope->applyScheduleFilters($q, $filters))
            ->when($extra['form_type'] ?? null, fn (Builder $q, $type) => $q->where('instrument_snapshot->type', $type))
            ->with(['execution.schedule.tuk', 'execution.schedule.scheme', 'execution.applicant', 'execution.registration', 'execution.scheme', 'execution.assessor.user'])
            ->orderByDesc('id')
            ->paginate((int) config('sim_serti.assessment_admin.per_page', 20))
            ->withQueryString();

        return view('certification-administration.forms.index', [
            'filters' => $filters,
            'extra' => $extra,
            'options' => $scope->options($user),
            'items' => $items,
            'formTypes' => $forms->formTypes(),
        ]);
    }

    public function show(Request $request, AssessmentAdminScopeService $scope, AssessmentFormService $forms, PrintDocumentService $print, int $item): View
    {
        /** @var User $user */
        $user = $request->user();
        $model = $this->scopedItem($user, $scope, $item);
        $document = $forms->ensureDocument($user, $model);

        return $print->view([
            ...$forms->presentData($model, $document),
            'preview' => true,
        ]);
    }

    public function print(Request $request, AssessmentAdminScopeService $scope, AssessmentFormService $forms, PrintDocumentService $print, int $item): View
    {
        /** @var User $user */
        $user = $request->user();
        $model = $this->scopedItem($user, $scope, $item);
        $document = $forms->ensureDocument($user, $model);
        $document = $forms->recordPrint($document, $user, $request, 'html');

        return $print->view([
            ...$forms->presentData($model, $document),
            'autoPrint' => true,
        ]);
    }

    public function pdf(Request $request, AssessmentAdminScopeService $scope, AssessmentFormService $forms, PrintDocumentService $print, int $item): Response
    {
        /** @var User $user */
        $user = $request->user();
        $model = $this->scopedItem($user, $scope, $item);
        $document = $forms->ensureDocument($user, $model);
        $document = $forms->recordPrint($document, $user, $request, 'pdf');
        $data = $forms->presentData($model, $document);

        return $print->pdf($data, $data['filename']);
    }

    public function docx(Request $request, AssessmentAdminScopeService $scope, AssessmentFormService $forms, PrintDocumentService $print, int $item): Response
    {
        /** @var User $user */
        $user = $request->user();
        $model = $this->scopedItem($user, $scope, $item);
        $document = $forms->ensureDocument($user, $model);
        $document = $forms->recordPrint($document, $user, $request, 'docx');
        $data = $forms->presentData($model, $document);

        return $print->docx($data, $data['filename']);
    }

    private function scopedItem(User $user, AssessmentAdminScopeService $scope, int $itemId): AssessmentExecutionInstrument
    {
        $item = AssessmentExecutionInstrument::query()
            ->whereKey($itemId)
            ->whereHas('execution', fn (Builder $q) => $q->whereIn('assessment_schedule_id', $scope->schedules($user)->select('id')))
            ->first();

        abort_if($item === null, 404);

        return $item;
    }
}
