<?php

namespace App\Modules\Applicants\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Applicants\Http\Requests\ConfirmApplicantImportRequest;
use App\Modules\Applicants\Http\Requests\PreviewApplicantImportRequest;
use App\Modules\Applicants\Models\ApplicantImportBatch;
use App\Modules\Applicants\Services\ApplicantImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicantImportController extends Controller
{
    public function __construct(private readonly ApplicantImportService $imports) {}

    public function index(Request $request): View
    {
        Gate::authorize('import', Applicant::class);

        return view('applicants.admin.import', [
            'batches' => ApplicantImportBatch::query()
                ->with('user:id,name')
                ->latest('id')
                ->limit(25)
                ->get(),
            'headers' => ApplicantImportService::HEADERS,
        ]);
    }

    public function template(Request $request): StreamedResponse
    {
        Gate::authorize('import', Applicant::class);

        $content = "\xEF\xBB\xBF".$this->imports->template();

        return response()->streamDownload(static function () use ($content): void {
            echo $content;
        }, 'template-impor-asesi.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function preview(PreviewApplicantImportRequest $request): View
    {
        Gate::authorize('import', Applicant::class);

        /** @var User $actor */
        $actor = $request->user();
        $result = $this->imports->preview($request->file('file'), $actor, $request);

        return view('applicants.admin.import-preview', [
            'batch' => $result['batch'],
            'rows' => array_slice($result['rows'], 0, 100),
            'summary' => $result['summary'],
        ]);
    }

    public function confirm(ConfirmApplicantImportRequest $request): RedirectResponse
    {
        Gate::authorize('import', Applicant::class);

        /** @var User $actor */
        $actor = $request->user();
        $batch = ApplicantImportBatch::query()
            ->where('token', (string) $request->validated('batch_token'))
            ->where('user_id', $actor->getKey())
            ->firstOrFail();

        $result = $this->imports->confirm($batch, $actor, $request);
        $fresh = $result['batch'];

        $message = $result['queued']
            ? 'Impor besar masuk antrean proses. Pantau status batch pada daftar di bawah.'
            : "Impor selesai: {$fresh->imported_rows} data dibuat, {$fresh->skipped_rows} baris dilewati.";

        return redirect()
            ->route('applicants.import.index')
            ->with('success', $message);
    }
}
