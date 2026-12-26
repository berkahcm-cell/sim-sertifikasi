<?php

namespace App\Modules\CertificationAdministration\Http\Controllers;

use App\Models\User;
use App\Modules\CertificationAdministration\Services\AssessmentAdminScopeService;
use App\Modules\CertificationAdministration\Support\DocumentType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class PrintHistoryController extends Controller
{
    public function index(Request $request, AssessmentAdminScopeService $scope): View
    {
        /** @var User $user */
        $user = $request->user();
        $filters = $scope->filters($user, $request->query());
        $extra = $request->validate([
            'document_type' => ['nullable', 'string', 'in:'.implode(',', DocumentType::values())],
            'printed_by' => ['nullable', 'integer', 'min:1'],
        ]);

        $logs = $scope->printLogs($user)
            ->with(['schedule', 'tuk', 'scheme', 'assessor', 'printer', 'document'])
            ->when($filters['date_from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date))
            ->when($filters['scheme_id'] ?? null, fn (Builder $q, $id) => $q->where('scheme_id', $id))
            ->when($filters['tuk_id'] ?? null, fn (Builder $q, $id) => $q->where('tuk_id', $id))
            ->when($filters['assessor_id'] ?? null, fn (Builder $q, $id) => $q->where('assessor_id', $id))
            ->when($extra['document_type'] ?? null, fn (Builder $q, $type) => $q->where('document_type', $type))
            ->when($extra['printed_by'] ?? null, fn (Builder $q, $id) => $q->where('printed_by', $id))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate((int) config('sim_serti.assessment_admin.per_page', 20))
            ->withQueryString();

        return view('certification-administration.print-history.index', [
            'filters' => $filters,
            'extra' => $extra,
            'options' => $scope->options($user),
            'logs' => $logs,
            'documentTypes' => DocumentType::options(),
        ]);
    }
}
