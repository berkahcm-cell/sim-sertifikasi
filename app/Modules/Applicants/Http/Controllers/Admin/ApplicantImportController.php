<?php

namespace App\Modules\Applicants\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Applicants\Http\Requests\ApplyApplicantImportMappingRequest;
use App\Modules\Applicants\Http\Requests\ConfirmApplicantImportRequest;
use App\Modules\Applicants\Http\Requests\PreviewApplicantImportRequest;
use App\Modules\Applicants\Models\ApplicantImportBatch;
use App\Modules\Applicants\Services\ApplicantImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicantImportController extends Controller
{
    public function __construct(private readonly ApplicantImportService $imports) {}

    public function index(Request $request): View
    {
        Gate::authorize('import', Applicant::class);

        /** @var User $actor */
        $actor = $request->user();
        $isMitra = $actor->hasRole(\App\Enums\UserRole::AdminMitra->value)
            && ! $actor->hasAnyRole([\App\Enums\UserRole::Superadmin->value, \App\Enums\UserRole::AdminLsp->value]);

        return view('applicants.admin.import', [
            'batches' => ApplicantImportBatch::query()
                ->with('user:id,name')
                ->when($isMitra, fn ($query) => $query->where('user_id', $actor->getKey()))
                ->latest('id')
                ->limit(25)
                ->get(),
            'headers' => ApplicantImportService::HEADERS,
            'templateLabels' => ApplicantImportService::TEMPLATE_LABELS,
            'templateFields' => ApplicantImportService::TEMPLATE_FIELDS,
        ]);
    }

    public function template(Request $request): StreamedResponse
    {
        Gate::authorize('import', Applicant::class);

        if ($request->query('format') === 'xlsx') {
            $content = $this->imports->templateXlsx();

            return response()->streamDownload(static function () use ($content): void {
                echo $content;
            }, 'template-impor-asesi.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]);
        }

        if ($request->query('variant') === 'ringkas') {
            $content = "\xEF\xBB\xBF".$this->imports->templateCsv();

            return response()->streamDownload(static function () use ($content): void {
                echo $content;
            }, 'template-impor-asesi-ringkas.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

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

        $result = $this->imports->preview($request->file('file'), $actor, $request, [
            'mode' => $request->validated('mode'),
            'create_account' => $request->has('create_account')
                ? $request->boolean('create_account')
                : true,
        ]);

        if ($result['needs_mapping']) {
            return view('applicants.admin.import-mapping', [
                'batch' => $result['batch'],
                'headers' => $result['headers'],
                'mapping' => $result['mapping'],
                'mode' => $result['mode'],
                'templateFields' => ApplicantImportService::TEMPLATE_FIELDS,
                'templateLabels' => array_combine(
                    ApplicantImportService::TEMPLATE_FIELDS,
                    ApplicantImportService::TEMPLATE_LABELS,
                ),
            ]);
        }

        return view('applicants.admin.import-preview', [
            'batch' => $result['batch'],
            'rows' => array_slice($result['rows'], 0, 100),
            'summary' => $result['summary'],
            'mode' => $result['mode'],
        ]);
    }

    public function applyMapping(ApplyApplicantImportMappingRequest $request): View|RedirectResponse
    {
        Gate::authorize('import', Applicant::class);

        /** @var User $actor */
        $actor = $request->user();

        $batch = ApplicantImportBatch::query()
            ->where('token', (string) $request->validated('batch_token'))
            ->where('user_id', $actor->getKey())
            ->firstOrFail();

        $mapping = array_filter(
            (array) $request->validated('mapping'),
            static fn ($value): bool => $value !== null && $value !== '',
        );

        try {
            $result = $this->imports->applyMapping(
                $batch,
                $mapping,
                $request->validated('mode'),
                $actor,
                $request,
            );
        } catch (ValidationException $exception) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors($exception->errors());
        }

        return view('applicants.admin.import-preview', [
            'batch' => $result['batch'],
            'rows' => array_slice($result['rows'], 0, 100),
            'summary' => $result['summary'],
            'mode' => $result['mode'],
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
            : "Impor selesai: {$fresh->imported_rows} data dibuat, ".((int) $fresh->updated_rows)." diperbarui, {$fresh->skipped_rows} baris dilewati.";

        return redirect()
            ->route('applicants.import.index')
            ->with('success', $message);
    }

    public function report(Request $request, string $token): StreamedResponse
    {
        Gate::authorize('import', Applicant::class);

        /** @var User $actor */
        $actor = $request->user();
        $batch = ApplicantImportBatch::query()->where('token', $token)->firstOrFail();

        // Admin Mitra hanya boleh mengunduh laporan batch miliknya sendiri;
        // mencegah kebocoran data lintas mitra melalui daftar/tautan laporan.
        $isMitra = $actor->hasRole(\App\Enums\UserRole::AdminMitra->value)
            && ! $actor->hasAnyRole([\App\Enums\UserRole::Superadmin->value, \App\Enums\UserRole::AdminLsp->value]);

        if ($isMitra && (int) $batch->user_id !== (int) $actor->getKey()) {
            abort(404);
        }

        return $this->imports->report($batch, $actor, $request);
    }
}
