<?php

namespace App\Modules\Registration\Services;

use App\Enums\Apl02Status;
use App\Enums\NotificationStatus;
use App\Enums\RegistrationStatus;
use App\Models\FileAttachment;
use App\Models\User;
use App\Modules\Notification\Models\Notification;
use App\Modules\Registration\Models\Apl02Answer;
use App\Modules\Registration\Models\Apl02Form;
use App\Modules\Registration\Models\Registration;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\SchemeManagement\Models\PerformanceCriterion;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Layanan formulir APL-02 (asesmen mandiri).
 *
 * APL-02 hanya menampung penilaian mandiri Asesi. Layanan ini tidak pernah
 * menetapkan keputusan kompetensi final; status "accepted" hanya berarti
 * kelengkapan administratif formulir diterima.
 */
class Apl02Service
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly Apl02NumberGenerator $numbers,
    ) {}

    public function create(Registration $registration, User $actor, Request $request): Apl02Form
    {
        if ($registration->apl02Form()->exists()) {
            throw ValidationException::withMessages([
                'apl02' => 'Formulir APL-02 untuk pendaftaran ini sudah tersedia.',
            ]);
        }

        if (blank($registration->registration_number)) {
            throw ValidationException::withMessages([
                'apl02' => 'Formulir APL-02 hanya dapat dibuat setelah pendaftaran memiliki nomor.',
            ]);
        }

        if (in_array($registration->status, [RegistrationStatus::Draft, RegistrationStatus::Withdrawn, RegistrationStatus::Rejected], true)) {
            throw ValidationException::withMessages([
                'apl02' => 'Pendaftaran dengan status '.$registration->status->label().' belum dapat diisi APL-02.',
            ]);
        }

        $apl01 = $registration->apl01Form()->first();

        if (! $apl01 || ! $apl01->status->isVerified()) {
            throw ValidationException::withMessages([
                'apl02' => 'APL-02 hanya dapat dibuat setelah APL-01 terverifikasi.',
            ]);
        }

        $attempts = max((int) config('sim_serti.apl02_number_max_retries', 5), 1);

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            try {
                return DB::transaction(function () use ($registration, $apl01, $actor, $request): Apl02Form {
                    if ($registration->apl02Form()->lockForUpdate()->exists()) {
                        throw ValidationException::withMessages([
                            'apl02' => 'Formulir APL-02 untuk pendaftaran ini sudah tersedia.',
                        ]);
                    }

                    $registration->loadMissing('applicant');
                    $applicant = $registration->applicant;

                    $form = Apl02Form::create([
                        'registration_id' => $registration->getKey(),
                        'applicant_id' => $applicant?->getKey(),
                        'apl01_form_id' => $apl01->getKey(),
                        'form_number' => $this->numbers->generate(),
                        'scheme_id' => $registration->scheme_id,
                        'scheme_version_id' => $registration->scheme_version_id,
                        'form_version' => (string) config('sim_serti.apl02_form_version', '1.0'),
                        'status' => Apl02Status::Draft,
                        'started_at' => now(),
                        'data' => [
                            'statement' => [
                                'accepted' => false,
                                'version' => (string) config('sim_serti.apl02_statement_version', '1.0'),
                            ],
                        ],
                        'created_by' => $actor->getKey(),
                        'updated_by' => $actor->getKey(),
                    ]);

                    $this->audit->record(
                        $actor,
                        'apl02.created',
                        $form,
                        null,
                        [
                            'form_number' => $form->form_number,
                            'registration_id' => $registration->getKey(),
                            'scheme_id' => $form->scheme_id,
                        ],
                        "Formulir {$form->form_number} dibuat sebagai draf asesmen mandiri.",
                        $request,
                    );

                    return $form;
                });
            } catch (QueryException $exception) {
                if ($attempt < $attempts && $this->isUniqueViolation($exception)) {
                    continue;
                }

                throw $exception;
            }
        }

        throw ValidationException::withMessages([
            'apl02' => 'Nomor formulir APL-02 gagal dibuat. Silakan coba kembali.',
        ]);
    }

    /**
     * Simpan jawaban bertahap per unit/KUK.
     *
     * @param  array<int, array<string, mixed>>  $answers
     */
    public function saveAnswers(Apl02Form $form, array $answers, User $actor, Request $request): Apl02Form
    {
        return DB::transaction(function () use ($form, $answers, $actor, $request): Apl02Form {
            /** @var Apl02Form $locked */
            $locked = Apl02Form::query()->whereKey($form->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->isEditableByApplicant()) {
                throw ValidationException::withMessages([
                    'apl02' => 'Formulir dengan status '.$locked->status->label().' tidak dapat diubah.',
                ]);
            }

            $touched = [];

            foreach ($answers as $row) {
                $criterionId = (int) ($row['performance_criteria_id'] ?? 0);
                $criterion = $this->criterionForScheme($criterionId, (int) $locked->scheme_id);

                if (! $criterion) {
                    throw ValidationException::withMessages([
                        'answers' => 'Terdapat KUK yang tidak berasal dari skema pendaftaran.',
                    ]);
                }

                Apl02Answer::query()->updateOrCreate(
                    [
                        'apl02_form_id' => $locked->getKey(),
                        'performance_criteria_id' => $criterion->getKey(),
                    ],
                    [
                        'competency_unit_id' => $criterion->element?->unit?->getKey(),
                        'competency_element_id' => $criterion->element?->getKey(),
                        'self_assessment' => $this->nullable($row['self_assessment'] ?? null),
                        'evidence_description' => $this->nullable($row['evidence_description'] ?? null),
                        'experience_reference' => $this->nullable($row['experience_reference'] ?? null),
                        'applicant_notes' => $this->nullable($row['applicant_notes'] ?? null),
                    ],
                );

                $touched[] = $criterion->getKey();
            }

            $locked->forceFill(['updated_by' => $actor->getKey()])->save();

            $this->audit->record(
                $actor,
                $locked->status === Apl02Status::Revision ? 'apl02.revision_saved' : 'apl02.draft_saved',
                $locked,
                null,
                [
                    'saved_criteria' => array_values(array_unique($touched)),
                    'saved_count' => count(array_unique($touched)),
                ],
                "Draf jawaban APL-02 {$locked->form_number} disimpan.",
                $request,
            );

            return $locked;
        });
    }

    public function submit(Apl02Form $form, User $actor, Request $request): Apl02Form
    {
        return DB::transaction(function () use ($form, $actor, $request): Apl02Form {
            /** @var Apl02Form $locked */
            $locked = Apl02Form::query()->whereKey($form->getKey())->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            if (! $locked->canBeSubmitted()) {
                throw ValidationException::withMessages([
                    'apl02' => 'Formulir dengan status '.$from->label().' tidak dapat diajukan.',
                ]);
            }

            $missing = $this->missingAnswers($locked);

            if ($missing !== []) {
                throw ValidationException::withMessages([
                    'apl02' => 'Formulir belum lengkap. Lengkapi: '.implode(', ', array_slice($missing, 0, 8)).(count($missing) > 8 ? ' dan lainnya' : '').'.',
                ]);
            }

            $target = $from === Apl02Status::Revision ? Apl02Status::Resubmitted : Apl02Status::Submitted;
            $snapshot = $this->snapshot($locked);

            $locked->forceFill([
                'status' => $target,
                'submitted_at' => now(),
                'snapshot' => $snapshot,
                'updated_by' => $actor->getKey(),
                'data' => array_merge((array) $locked->data, [
                    'statement' => [
                        'accepted' => true,
                        'version' => (string) config('sim_serti.apl02_statement_version', '1.0'),
                    ],
                ]),
            ])->save();

            $this->audit->record(
                $actor,
                $target === Apl02Status::Resubmitted ? 'apl02.resubmitted' : 'apl02.submitted',
                $locked,
                ['status' => $from->value],
                ['status' => $target->value, 'submitted_at' => $locked->submitted_at?->toIso8601String()],
                "Formulir APL-02 {$locked->form_number} diajukan sebagai asesmen mandiri.",
                $request,
            );
            $this->notify($locked, $target);

            return $locked;
        });
    }

    public function transition(Apl02Form $form, Apl02Status $target, ?string $notes, User $actor, Request $request): Apl02Form
    {
        return DB::transaction(function () use ($form, $target, $notes, $actor, $request): Apl02Form {
            /** @var Apl02Form $locked */
            $locked = Apl02Form::query()->whereKey($form->getKey())->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            if (! $from->canTransitionTo($target) || in_array($target, [Apl02Status::Submitted, Apl02Status::Resubmitted], true)) {
                throw ValidationException::withMessages([
                    'status' => "Transisi dari {$from->label()} ke {$target->label()} tidak diizinkan.",
                ]);
            }

            $notes = $this->nullable($notes);

            if ($target->requiresReason() && $notes === null) {
                throw ValidationException::withMessages([
                    'notes' => "Catatan wajib diisi untuk status {$target->label()}.",
                ]);
            }

            $locked->forceFill([
                'status' => $target,
                'reviewed_at' => now(),
                'reviewed_by' => $actor->getKey(),
                'review_notes' => $notes,
                'updated_by' => $actor->getKey(),
            ])->save();

            $this->audit->record(
                $actor,
                'apl02.status_changed',
                $locked,
                ['status' => $from->value],
                ['status' => $target->value, 'notes' => $notes],
                "Status formulir APL-02 {$locked->form_number} diubah dari {$from->label()} menjadi {$target->label()}.",
                $request,
            );
            $this->notify($locked, $target, $notes);

            return $locked;
        });
    }

    public function storeEvidence(
        Apl02Form $form,
        Apl02Answer $answer,
        UploadedFile $file,
        User $actor,
        Request $request,
    ): FileAttachment {
        $this->ensureAnswerBelongsToForm($form, $answer);

        if (! $form->isEditableByApplicant()) {
            throw ValidationException::withMessages([
                'evidence' => 'Bukti hanya dapat diunggah saat formulir berstatus draf atau revisi.',
            ]);
        }

        $disk = 'local';
        $directory = "apl02/{$form->registration_id}/evidence";
        $path = $file->store($directory, $disk);

        try {
            return DB::transaction(function () use ($form, $answer, $file, $actor, $request, $disk, $path): FileAttachment {
                $attachment = FileAttachment::create([
                    'attachable_type' => $answer->getMorphClass(),
                    'attachable_id' => $answer->getKey(),
                    'category' => 'apl02_evidence',
                    'disk' => $disk,
                    'path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                    'size' => (int) $file->getSize(),
                    'checksum' => hash_file('sha256', $file->getRealPath()),
                    'is_private' => true,
                    'uploaded_by' => $actor->getKey(),
                    'metadata' => [
                        'apl02_form_id' => $form->getKey(),
                        'performance_criteria_id' => $answer->performance_criteria_id,
                    ],
                ]);

                $this->audit->record(
                    $actor,
                    'apl02.evidence_uploaded',
                    $form,
                    null,
                    [
                        'attachment_id' => $attachment->getKey(),
                        'performance_criteria_id' => $answer->performance_criteria_id,
                        'original_name' => $attachment->original_name,
                    ],
                    "Bukti pendukung {$attachment->original_name} diunggah untuk {$form->form_number}.",
                    $request,
                );

                return $attachment;
            });
        } catch (\Throwable $exception) {
            Storage::disk($disk)->delete($path);

            throw $exception;
        }
    }

    public function deleteEvidence(Apl02Form $form, FileAttachment $attachment, User $actor, Request $request): void
    {
        $answer = $attachment->attachable;

        if (! $answer instanceof Apl02Answer) {
            abort(404);
        }

        $this->ensureAnswerBelongsToForm($form, $answer);

        if (! $form->isEditableByApplicant()) {
            throw ValidationException::withMessages([
                'evidence' => 'Bukti hanya dapat dihapus saat formulir berstatus draf atau revisi.',
            ]);
        }

        DB::transaction(function () use ($form, $attachment, $actor, $request): void {
            $snapshot = [
                'attachment_id' => $attachment->getKey(),
                'original_name' => $attachment->original_name,
                'performance_criteria_id' => data_get($attachment->metadata, 'performance_criteria_id'),
            ];

            Storage::disk($attachment->disk ?: 'local')->delete($attachment->path);
            $attachment->delete();

            $this->audit->record(
                $actor,
                'apl02.evidence_deleted',
                $form,
                $snapshot,
                null,
                "Bukti pendukung {$snapshot['original_name']} dihapus dari {$form->form_number}.",
                $request,
            );
        });
    }

    public function ensureAnswerBelongsToForm(Apl02Form $form, Apl02Answer $answer): void
    {
        abort_unless((int) $answer->apl02_form_id === (int) $form->getKey(), 404);
    }

    /** @return Collection<int, CompetencyUnit> */
    public function units(Apl02Form $form): Collection
    {
        return $form->competencyUnits()
            ->with(['elements.performanceCriteria'])
            ->get();
    }

    /** @return Collection<int, PerformanceCriterion> */
    public function criteria(Apl02Form $form): Collection
    {
        return PerformanceCriterion::query()
            ->whereHas('element.unit', fn ($query) => $query->where('scheme_id', $form->scheme_id))
            ->with(['element.unit'])
            ->get();
    }

    /**
     * @return list<string>
     */
    public function missingAnswers(Apl02Form $form): array
    {
        $options = array_keys((array) config('sim_serti.apl02_self_assessment_options', ['K' => 'Kompeten', 'BK' => 'Belum Kompeten']));
        $criteria = $this->criteria($form);
        $answers = $form->answers()->with('attachments')->get()->keyBy('performance_criteria_id');
        $requireEvidence = (bool) config('sim_serti.apl02_evidence_required', false);
        $missing = [];

        foreach ($criteria as $criterion) {
            $answer = $answers->get($criterion->getKey());

            if (! $answer || blank($answer->self_assessment) || ! in_array($answer->self_assessment, $options, true)) {
                $missing[] = 'KUK '.$criterion->code.' ('.$criterion->element?->unit?->code.')';

                continue;
            }

            if ($requireEvidence && $answer->attachments->isEmpty()) {
                $missing[] = 'Bukti KUK '.$criterion->code.' ('.$criterion->element?->unit?->code.')';
            }
        }

        return $missing;
    }

    /**
     * Ringkasan progres berdasarkan jawaban yang benar-benar tersimpan.
     *
     * @return array{units: int, elements: int, criteria: int, answered: int, percentage: int, unit_rows: array<int, array<string, mixed>>}
     */
    public function progress(Apl02Form $form): array
    {
        $units = $this->units($form);
        $answers = $form->answers()->get()->keyBy('performance_criteria_id');
        $options = array_keys((array) config('sim_serti.apl02_self_assessment_options', ['K', 'BK']));
        $totalCriteria = 0;
        $answered = 0;
        $totalElements = 0;
        $rows = [];

        foreach ($units as $unit) {
            $unitCriteria = 0;
            $unitAnswered = 0;

            foreach ($unit->elements as $element) {
                $totalElements++;
                foreach ($element->performanceCriteria as $criterion) {
                    $unitCriteria++;
                    $totalCriteria++;
                    $answer = $answers->get($criterion->getKey());

                    if ($answer && filled($answer->self_assessment) && in_array($answer->self_assessment, $options, true)) {
                        $unitAnswered++;
                        $answered++;
                    }
                }
            }

            $rows[] = [
                'unit' => $unit,
                'elements' => $unit->elements->count(),
                'criteria' => $unitCriteria,
                'answered' => $unitAnswered,
                'percentage' => $unitCriteria > 0 ? (int) round($unitAnswered / $unitCriteria * 100) : 0,
            ];
        }

        return [
            'units' => $units->count(),
            'elements' => $totalElements,
            'criteria' => $totalCriteria,
            'answered' => $answered,
            'percentage' => $totalCriteria > 0 ? (int) round($answered / $totalCriteria * 100) : 0,
            'unit_rows' => $rows,
        ];
    }

    /** @return array<string, mixed> */
    public function snapshot(Apl02Form $form): array
    {
        $form->loadMissing(['registration.scheme', 'registration.mitra', 'registration.tuk', 'applicant', 'schemeVersion']);
        $units = $this->units($form);
        $answers = $form->answers()->with('attachments')->get()->keyBy('performance_criteria_id');
        $registration = $form->registration;

        $unitSnapshots = $units->map(fn ($unit): array => [
            'id' => $unit->getKey(),
            'code' => $unit->code,
            'title' => $unit->title,
            'description' => $unit->description,
            'elements' => $unit->elements->map(fn ($element): array => [
                'id' => $element->getKey(),
                'code' => $element->code,
                'title' => $element->title,
                'description' => $element->description,
                'criteria' => $element->performanceCriteria->map(function ($criterion) use ($answers): array {
                    $answer = $answers->get($criterion->getKey());

                    return [
                        'id' => $criterion->getKey(),
                        'code' => $criterion->code,
                        'description' => $criterion->description,
                        'self_assessment' => $answer?->self_assessment,
                        'self_assessment_label' => $answer?->self_assessment
                            ? (config('sim_serti.apl02_self_assessment_options', [])[$answer->self_assessment] ?? $answer->self_assessment)
                            : null,
                        'evidence_description' => $answer?->evidence_description,
                        'experience_reference' => $answer?->experience_reference,
                        'applicant_notes' => $answer?->applicant_notes,
                        'evidences' => ($answer?->attachments ?? collect())->map(fn (FileAttachment $attachment): array => [
                            'id' => $attachment->getKey(),
                            'original_name' => $attachment->original_name,
                            'mime_type' => $attachment->mime_type,
                            'size' => $attachment->size,
                        ])->values()->all(),
                    ];
                })->values()->all(),
            ])->values()->all(),
        ])->values()->all();

        return [
            'form' => [
                'number' => $form->form_number,
                'version' => $form->form_version,
                'status' => Apl02Status::Submitted->value,
            ],
            'registration' => [
                'number' => $registration?->registration_number,
                'scheme' => $registration?->scheme?->name,
                'scheme_code' => $registration?->scheme?->code,
                'mitra' => $registration?->mitra?->name,
                'tuk' => $registration?->tuk?->name,
                'scheme_version' => $form->schemeVersion?->version ?? $registration?->scheme?->version,
            ],
            'applicant' => [
                'name' => $form->applicant?->name ?? $registration?->applicant?->name,
                'nik_masked' => $form->applicant?->maskedNik(),
                'email' => $form->applicant?->email,
            ],
            'units' => $unitSnapshots,
            'statement' => [
                'text' => $form->statementText(),
                'version' => (string) config('sim_serti.apl02_statement_version', '1.0'),
                'accepted' => true,
            ],
            'submitted_at' => now()->toIso8601String(),
        ];
    }

    private function criterionForScheme(int $criterionId, int $schemeId): ?PerformanceCriterion
    {
        if ($criterionId <= 0) {
            return null;
        }

        return PerformanceCriterion::query()
            ->whereKey($criterionId)
            ->whereHas('element.unit', fn ($query) => $query->where('scheme_id', $schemeId))
            ->with(['element.unit'])
            ->first();
    }

    private function notify(Apl02Form $form, Apl02Status $status, ?string $notes = null): void
    {
        $user = $form->applicant?->user ?? $form->registration?->applicant?->user;

        if (! $user) {
            return;
        }

        $titles = [
            Apl02Status::Submitted->value => 'Formulir APL-02 diajukan',
            Apl02Status::UnderReview->value => 'Formulir APL-02 sedang ditinjau',
            Apl02Status::Revision->value => 'Formulir APL-02 memerlukan revisi',
            Apl02Status::Resubmitted->value => 'Formulir APL-02 diajukan ulang',
            Apl02Status::Accepted->value => 'Formulir APL-02 diterima secara administratif',
            Apl02Status::Rejected->value => 'Formulir APL-02 ditolak',
        ];

        $message = "Status formulir {$form->displayNumber()} menjadi {$status->label()}.";

        if ($notes) {
            $message .= ' Catatan: '.$notes;
        }

        Notification::create([
            'user_id' => $user->getKey(),
            'notifiable_type' => $form->getMorphClass(),
            'notifiable_id' => $form->getKey(),
            'type' => 'apl02.'.$status->value,
            'title' => $titles[$status->value] ?? 'Pembaruan formulir APL-02',
            'message' => $message,
            'channel' => 'database',
            'status' => NotificationStatus::Sent,
            'sent_at' => now(),
            'data' => ['form_number' => $form->form_number, 'status' => $status->value],
        ]);
    }

    private function nullable(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function isUniqueViolation(QueryException $exception): bool
    {
        return ($exception->errorInfo[0] ?? null) === '23505'
            || (string) $exception->getCode() === '23505';
    }
}
