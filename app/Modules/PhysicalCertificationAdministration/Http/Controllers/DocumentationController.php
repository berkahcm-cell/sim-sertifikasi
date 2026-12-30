<?php

namespace App\Modules\PhysicalCertificationAdministration\Http\Controllers;

use App\Models\FileAttachment;
use App\Models\User;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalAdminScopeService;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalSourceDataService;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

final class DocumentationController extends Controller
{
    public function __construct(
        private readonly PhysicalAdminScopeService $scope,
        private readonly AuditLogService $audit,
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scope->isAllowed($user), 403);
        $filters = $this->scope->filters($user, $request->query());

        $scheduleIds = $this->scope->applyScheduleFilters($this->scope->schedules($user), $filters)
            ->pluck('id')->all();

        $attachments = FileAttachment::query()
            ->with('uploader')
            ->where('attachable_type', (new AssessmentSchedule)->getMorphClass())
            ->whereIn('attachable_id', $scheduleIds)
            ->orderByDesc('id')
            ->paginate((int) config('sim_serti.physical_admin.per_page', 20))
            ->withQueryString();

        $activities = $this->scope->applyScheduleFilters($this->scope->schedules($user), $filters)
            ->with(['scheme', 'tuk'])
            ->orderByDesc('assessment_date')
            ->limit(100)
            ->get();
        $scheduleMap = AssessmentSchedule::query()->whereIn('id', $scheduleIds)->get()->keyBy('id');

        return view('physical-certification-administration.documentation', [
            'attachments' => $attachments,
            'activities' => $activities,
            'scheduleMap' => $scheduleMap,
            'filters' => $filters,
            'options' => $this->scope->options($user),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->can('physical-admin.documentation.manage'), 403);

        $validated = $request->validate([
            'assessment_schedule_id' => ['required', 'integer', 'min:1'],
            'category' => ['nullable', 'string', 'max:60'],
            'title' => ['nullable', 'string', 'max:180'],
            'file' => ['required', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx'],
        ]);

        $schedule = $this->scope->schedule($user, (int) $validated['assessment_schedule_id']);
        $file = $validated['file'];
        $disk = (string) config('sim_serti.physical_admin.storage_disk', 'local');
        $root = trim((string) config('sim_serti.physical_admin.storage_root', 'physical-documents'), '/');
        $extension = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $path = $file->storeAs($root.'/documentation/'.$schedule->id, now()->format('YmdHis').'-'.bin2hex(random_bytes(5)).'.'.$extension, $disk);
        $binary = Storage::disk($disk)->get($path);

        $attachment = FileAttachment::create([
            'attachable_type' => $schedule->getMorphClass(),
            'attachable_id' => $schedule->id,
            'category' => trim((string) ($validated['category'] ?? 'dokumentasi_kegiatan')) ?: 'dokumentasi_kegiatan',
            'disk' => $disk,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => strlen((string) $binary),
            'checksum' => hash('sha256', (string) $binary),
            'is_private' => true,
            'uploaded_by' => $user->getKey(),
            'metadata' => ['title' => trim((string) ($validated['title'] ?? '')) ?: $file->getClientOriginalName()],
        ]);

        $this->audit->recordEvent($user, 'physical_admin.documentation_uploaded', $attachment->getMorphClass(), $attachment->id, null, [
            'user_id' => $user->id,
            'role' => $user->preferredRole(),
            'tuk_id' => $schedule->tuk_id,
            'schedule_id' => $schedule->id,
            'file' => $path,
        ], 'Mengunggah dokumentasi kegiatan.', $request);

        return back()->with('status', 'Dokumentasi kegiatan diunggah ke penyimpanan privat.');
    }

    public function download(Request $request, int $attachment): Response
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scope->isAllowed($user), 403);
        $model = FileAttachment::query()
            ->where('attachable_type', (new AssessmentSchedule)->getMorphClass())
            ->findOrFail($attachment);
        $schedule = $this->scope->schedule($user, (int) $model->attachable_id);

        if ($this->scope->isTukAdmin($user) && (int) $user->tuk_id !== (int) $schedule->tuk_id) {
            abort(403);
        }

        $disk = $model->disk ?: (string) config('sim_serti.physical_admin.storage_disk', 'local');
        if (! Storage::disk($disk)->exists($model->path)) {
            abort(404, 'Berkas dokumentasi tidak ditemukan.');
        }

        return Storage::disk($disk)->download($model->path, $model->original_name ?: 'dokumentasi', [
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
        ]);
    }

    public function destroy(Request $request, int $attachment): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->can('physical-admin.documentation.manage'), 403);
        $model = FileAttachment::query()
            ->where('attachable_type', (new AssessmentSchedule)->getMorphClass())
            ->findOrFail($attachment);
        $schedule = $this->scope->schedule($user, (int) $model->attachable_id);
        abort_unless(! $this->scope->isTukAdmin($user) || (int) $user->tuk_id === (int) $schedule->tuk_id, 403);

        $path = $model->path;
        $disk = $model->disk ?: (string) config('sim_serti.physical_admin.storage_disk', 'local');
        $this->audit->recordEvent($user, 'physical_admin.documentation_deleted', $model->getMorphClass(), $model->id, ['file' => $path], ['schedule_id' => $schedule->id], 'Menghapus dokumentasi kegiatan.', $request);
        $model->delete();
        if ($path) {
            Storage::disk($disk)->delete($path);
        }

        return back()->with('status', 'Dokumentasi kegiatan dihapus.');
    }
}
