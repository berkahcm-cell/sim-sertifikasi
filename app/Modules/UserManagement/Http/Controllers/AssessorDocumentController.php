<?php

namespace App\Modules\UserManagement\Http\Controllers;

use App\Enums\AssessorDocumentType;
use App\Enums\DocumentStatus;
use App\Models\User;
use App\Modules\UserManagement\Http\Requests\StoreAssessorDocumentRequest;
use App\Modules\UserManagement\Http\Requests\VerifyAssessorDocumentRequest;
use App\Modules\UserManagement\Models\Assessor;
use App\Modules\UserManagement\Services\AssessorDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssessorDocumentController extends Controller
{
    public function __construct(
        private readonly AssessorDocumentService $documents,
    ) {}

    public function index(Request $request, Assessor $assessor): View
    {
        Gate::authorize('view', $assessor);

        return view('assessors.documents', [
            'assessor' => $assessor,
            'documents' => $assessor->documents()->with('uploader')->latest()->get(),
            'types' => AssessorDocumentType::options(),
            'verificationStatuses' => DocumentStatus::cases(),
            'maxKb' => (int) config('sim_serti.assessor_document_max_kb', 5120),
            'allowedMimes' => config('sim_serti.assessor_document_mimes', 'pdf,jpg,jpeg,png,doc,docx'),
            'canManage' => $request->user()?->can('manageDocuments', $assessor) ?? false,
        ]);
    }

    public function store(StoreAssessorDocumentRequest $request, Assessor $assessor): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $this->documents->store(
            $assessor,
            $request->file('document'),
            AssessorDocumentType::from($request->validated('type')),
            $request->validated('notes'),
            $actor,
            $request,
        );

        return redirect()->route('assessors.documents.index', $assessor)
            ->with('success', 'Dokumen asesor berhasil diunggah ke penyimpanan privat.');
    }

    public function download(Request $request, Assessor $assessor, int $document): StreamedResponse
    {
        Gate::authorize('downloadDocument', $assessor);

        $file = $assessor->documents()->whereKey($document)->firstOrFail();
        $disk = Storage::disk($file->disk);

        abort_unless($disk->exists($file->path), 404);

        return $disk->download($file->path, $file->original_name, [
            'Content-Type' => $file->mime_type,
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function verify(VerifyAssessorDocumentRequest $request, Assessor $assessor, int $document): RedirectResponse
    {
        $file = $assessor->documents()->whereKey($document)->firstOrFail();

        /** @var User $actor */
        $actor = $request->user();

        $this->documents->verify(
            $assessor,
            $file,
            DocumentStatus::from($request->validated('verification_status')),
            $request->validated('verification_notes'),
            $actor,
            $request,
        );

        return redirect()->route('assessors.documents.index', $assessor)
            ->with('success', 'Status verifikasi dokumen asesor berhasil diperbarui.');
    }

    public function destroy(Request $request, Assessor $assessor, int $document): RedirectResponse
    {
        Gate::authorize('manageDocuments', $assessor);

        $file = $assessor->documents()->whereKey($document)->firstOrFail();

        /** @var User $actor */
        $actor = $request->user();

        $this->documents->delete($assessor, $file, $actor, $request);

        return redirect()->route('assessors.documents.index', $assessor)
            ->with('success', 'Dokumen asesor berhasil dihapus dan aktivitasnya dicatat.');
    }
}
