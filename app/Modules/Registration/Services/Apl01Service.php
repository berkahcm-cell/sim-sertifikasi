<?php

namespace App\Modules\Registration\Services;

use App\Enums\DocumentStatus;
use App\Enums\FormStatus;
use App\Enums\NotificationStatus;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Notification\Models\Notification;
use App\Modules\Registration\Models\Apl01Document;
use App\Modules\Registration\Models\Apl01Form;
use App\Modules\Registration\Models\Apl01Requirement;
use App\Modules\Registration\Models\Apl01Verification;
use App\Modules\Registration\Models\DocumentVerification;
use App\Modules\Registration\Models\Registration;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class Apl01Service
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function create(Registration $registration, User $actor, Request $request): Apl01Form
    {
        if ($registration->apl01Form()->exists()) {
            throw ValidationException::withMessages([
                'apl01' => 'Formulir APL-01 untuk pendaftaran ini sudah tersedia.',
            ]);
        }

        if (blank($registration->registration_number)) {
            throw ValidationException::withMessages([
                'apl01' => 'Formulir APL-01 hanya dapat dibuat setelah pendaftaran memiliki nomor.',
            ]);
        }

        return DB::transaction(function () use ($registration, $actor, $request): Apl01Form {
            $registration->loadMissing('applicant');
            $applicant = $registration->applicant;
            $personal = $this->personalFromApplicant($applicant);
            $employment = $this->employmentFromApplicant($applicant);

            $form = Apl01Form::create([
                'registration_id' => $registration->getKey(),
                'applicant_id' => $applicant?->getKey(),
                'form_number' => $this->formNumber($registration),
                'form_version' => (string) config('sim_serti.apl01_form_version', '1.0'),
                'status' => FormStatus::Draft,
                'data' => [
                    'personal' => $personal,
                    'employment' => $employment,
                    'purpose' => null,
                    'purpose_other' => null,
                    'statement' => ['accepted' => false, 'version' => config('sim_serti.apl01_statement_version', '1.0')],
                ],
                'personal_data_snapshot' => $personal,
                'employment_data' => $employment,
                'created_by' => $actor->getKey(),
                'updated_by' => $actor->getKey(),
            ]);

            $this->recordStatus($form, FormStatus::Draft, 'Formulir APL-01 dibuat.', $actor);
            $this->audit->record(
                $actor,
                'apl01.created',
                $form,
                null,
                ['form_number' => $form->form_number, 'registration_id' => $registration->getKey()],
                "Formulir {$form->form_number} dibuat.",
                $request,
            );

            return $form;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveDraft(Apl01Form $form, array $data, User $actor, Request $request): Apl01Form
    {
        if (! $form->isEditableByApplicant()) {
            throw ValidationException::withMessages([
                'apl01' => 'Formulir dengan status '.$form->status->label().' tidak dapat diubah.',
            ]);
        }

        return DB::transaction(function () use ($form, $data, $actor, $request): Apl01Form {
            /** @var Apl01Form $locked */
            $locked = Apl01Form::query()->whereKey($form->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->isEditableByApplicant()) {
                throw ValidationException::withMessages([
                    'apl01' => 'Formulir sudah berubah status dan tidak dapat diubah.',
                ]);
            }

            $old = $this->auditValues($locked);
            $personal = $this->normalizePersonal($data['personal'] ?? []);
            $employment = $this->normalizeEmployment($data['employment'] ?? []);
            $purpose = $data['purpose'] ?? null;

            $locked->forceFill([
                'data' => [
                    'personal' => $personal,
                    'employment' => $employment,
                    'purpose' => $purpose,
                    'purpose_other' => $data['purpose_other'] ?? null,
                    'statement' => [
                        'accepted' => false,
                        'version' => (string) config('sim_serti.apl01_statement_version', '1.0'),
                    ],
                ],
                'personal_data_snapshot' => $personal,
                'employment_data' => $employment,
                'purpose' => $purpose,
                'updated_by' => $actor->getKey(),
            ])->save();

            $this->audit->record(
                $actor,
                'apl01.updated',
                $locked,
                $old,
                $this->auditValues($locked->fresh()),
                "Draf formulir {$locked->form_number} diperbarui.",
                $request,
            );

            return $locked;
        });
    }

    public function submit(Apl01Form $form, User $actor, Request $request): Apl01Form
    {
        return DB::transaction(function () use ($form, $actor, $request): Apl01Form {
            /** @var Apl01Form $locked */
            $locked = Apl01Form::query()->whereKey($form->getKey())->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            if (! $locked->canBeSubmitted()) {
                throw ValidationException::withMessages([
                    'apl01' => 'Formulir dengan status '.$from->label().' tidak dapat diajukan.',
                ]);
            }

            // Pernyataan dicatat lebih dulu agar pemeriksaan kelengkapan dapat
            // memverifikasi persetujuan. Transaksi dibatalkan bila ada field
            // atau dokumen wajib yang belum lengkap.
            $locked->forceFill([
                'personal_data_snapshot' => $locked->personalData(),
                'employment_data' => $locked->employmentData(),
                'statement_version' => (string) config('sim_serti.apl01_statement_version', '1.0'),
                'statement_accepted_at' => now(),
                'statement_accepted_by' => $actor->getKey(),
                'updated_by' => $actor->getKey(),
            ])->save();

            $locked->setAttribute('data', array_merge((array) $locked->data, [
                'statement' => [
                    'accepted' => true,
                    'version' => (string) config('sim_serti.apl01_statement_version', '1.0'),
                ],
            ]));
            $locked->save();

            $missing = $this->missingFields($locked);

            if ($missing !== []) {
                throw ValidationException::withMessages([
                    'apl01' => 'Formulir belum lengkap: '.implode(', ', $missing).'.',
                ]);
            }

            $locked->forceFill([
                'status' => FormStatus::Submitted,
                'submitted_at' => now(),
            ])->save();

            $this->recordStatus($locked, FormStatus::Submitted, 'Formulir diajukan oleh Asesi.', $actor);
            $this->audit->record(
                $actor,
                'apl01.submitted',
                $locked,
                ['status' => $from->value],
                ['status' => FormStatus::Submitted->value, 'submitted_at' => $locked->submitted_at?->toIso8601String()],
                "Formulir {$locked->form_number} diajukan untuk diverifikasi.",
                $request,
            );
            $this->notify($locked, FormStatus::Submitted);

            return $locked;
        });
    }

    public function transition(Apl01Form $form, FormStatus $target, ?string $notes, User $actor, Request $request): Apl01Form
    {
        return DB::transaction(function () use ($form, $target, $notes, $actor, $request): Apl01Form {
            /** @var Apl01Form $locked */
            $locked = Apl01Form::query()->whereKey($form->getKey())->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            if (! $from->canTransitionTo($target) || $target === FormStatus::Submitted) {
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

            $attributes = [
                'status' => $target,
                'reviewed_at' => now(),
                'reviewed_by' => $actor->getKey(),
                'review_notes' => $notes,
                'updated_by' => $actor->getKey(),
            ];

            $locked->forceFill($attributes)->save();
            $this->recordStatus($locked, $target, $notes, $actor);

            if ($target === FormStatus::Verified) {
                $this->markDocuments($locked, $actor);
            }

            $this->audit->record(
                $actor,
                'apl01.status_changed',
                $locked,
                ['status' => $from->value],
                ['status' => $target->value, 'notes' => $notes],
                "Status formulir {$locked->form_number} diubah dari {$from->label()} menjadi {$target->label()}.",
                $request,
            );
            $this->notify($locked, $target, $notes);

            return $locked;
        });
    }

    public function storeDocument(
        Apl01Form $form,
        Apl01Requirement $requirement,
        UploadedFile $file,
        User $actor,
        Request $request,
    ): Apl01Document {
        if (! $form->isEditableByApplicant()) {
            throw ValidationException::withMessages([
                'document' => 'Dokumen hanya dapat diunggah saat formulir berstatus draf atau revisi.',
            ]);
        }

        if ((int) $requirement->scheme_id !== (int) $form->registration->scheme_id) {
            throw ValidationException::withMessages([
                'requirement_id' => 'Persyaratan tidak sesuai dengan skema pendaftaran.',
            ]);
        }

        $disk = 'local';
        $directory = "apl01/{$form->registration_id}/documents";
        $path = $file->store($directory, $disk);

        try {
            return DB::transaction(function () use ($form, $requirement, $file, $actor, $request, $path): Apl01Document {
                $version = ((int) Apl01Document::query()
                    ->where('registration_id', $form->registration_id)
                    ->where('apl01_requirement_id', $requirement->getKey())
                    ->max('version')) + 1;

                Apl01Document::query()
                    ->where('registration_id', $form->registration_id)
                    ->where('apl01_requirement_id', $requirement->getKey())
                    ->where('is_current', true)
                    ->update(['is_current' => false]);

                $document = Apl01Document::create([
                    'registration_id' => $form->registration_id,
                    'apl01_form_id' => $form->getKey(),
                    'apl01_requirement_id' => $requirement->getKey(),
                    'document_type' => $requirement->code,
                    'title' => $requirement->name,
                    'file_path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                    'file_size' => $file->getSize(),
                    'checksum' => hash_file('sha256', $file->getRealPath()),
                    'version' => $version,
                    'is_current' => true,
                    'status' => DocumentStatus::Pending,
                    'uploaded_by' => $actor->getKey(),
                ]);

                $this->audit->record(
                    $actor,
                    'apl01.document_uploaded',
                    $form,
                    null,
                    [
                        'document_id' => $document->getKey(),
                        'requirement' => $requirement->name,
                        'original_name' => $document->original_name,
                        'version' => $version,
                    ],
                    "Dokumen {$document->original_name} diunggah untuk {$form->form_number}.",
                    $request,
                );

                return $document;
            });
        } catch (\Throwable $exception) {
            Storage::disk($disk)->delete($path);

            throw $exception;
        }
    }

    public function deleteDocument(Apl01Document $document, Apl01Form $form, User $actor, Request $request): void
    {
        if (! $form->isEditableByApplicant()) {
            throw ValidationException::withMessages([
                'document' => 'Dokumen hanya dapat dihapus saat formulir berstatus draf atau revisi.',
            ]);
        }

        DB::transaction(function () use ($document, $form, $actor, $request): void {
            $snapshot = [
                'document_id' => $document->getKey(),
                'original_name' => $document->original_name,
                'requirement' => $document->title,
            ];

            Storage::disk('local')->delete($document->file_path);
            $document->delete();

            $this->audit->record(
                $actor,
                'apl01.document_deleted',
                $form,
                $snapshot,
                null,
                "Dokumen {$snapshot['original_name']} dihapus dari {$form->form_number}.",
                $request,
            );
        });
    }

    /** @return Collection<int, Apl01Requirement> */
    public function requirements(Registration $registration): Collection
    {
        return Apl01Requirement::query()
            ->active()
            ->forScheme((int) $registration->scheme_id)
            ->orderBy('sequence_number')
            ->orderBy('id')
            ->get();
    }

    /** @return list<string> */
    public function missingFields(Apl01Form $form): array
    {
        $missing = [];
        $personal = $form->personalData();

        foreach ([
            'name' => 'Nama lengkap',
            'nik' => 'NIK',
            'birth_place' => 'Tempat lahir',
            'birth_date' => 'Tanggal lahir',
            'gender' => 'Jenis kelamin',
            'address' => 'Alamat',
            'province' => 'Provinsi',
            'city' => 'Kabupaten/Kota',
            'district' => 'Kecamatan',
            'village' => 'Kelurahan/Desa',
            'phone' => 'Nomor telepon',
            'email' => 'Email',
            'education_level' => 'Pendidikan terakhir',
        ] as $field => $label) {
            if (blank($personal[$field] ?? null)) {
                $missing[] = $label;
            }
        }

        $employment = $form->employmentData();

        if (blank($employment['status'] ?? null)) {
            $missing[] = 'Status pekerjaan';
        } elseif (in_array($employment['status'], ['employed', 'self_employed', 'other'], true)) {
            foreach ([
                'company_name' => 'Nama perusahaan/instansi',
                'position' => 'Jabatan',
                'company_address' => 'Alamat perusahaan',
                'company_phone' => 'Telepon perusahaan',
            ] as $field => $label) {
                if (blank($employment[$field] ?? null)) {
                    $missing[] = $label;
                }
            }
        }

        if (blank($form->purpose)) {
            $missing[] = 'Tujuan permohonan';
        } elseif ($form->purpose === 'other' && blank(data_get($form->data, 'purpose_other'))) {
            $missing[] = 'Tujuan lainnya';
        }

        $documents = $form->currentDocuments()->get()->keyBy('apl01_requirement_id');

        foreach ($this->requirements($form->registration) as $requirement) {
            if (! $requirement->is_required) {
                continue;
            }

            $document = $documents->get($requirement->getKey());

            if (! $document || in_array($document->status, [DocumentStatus::Invalid, DocumentStatus::NeedsRevision], true)) {
                $missing[] = 'Dokumen '.$requirement->name;
            }
        }

        if (! $form->statement_accepted_at && ! data_get($form->data, 'statement.accepted')) {
            $missing[] = 'Pernyataan kebenaran data';
        }

        return $missing;
    }

    /** @return array{personal: array<string, mixed>, employment: array<string, mixed>} */
    public function prefill(Registration $registration): array
    {
        $applicant = $registration->applicant;

        return [
            'personal' => $this->personalFromApplicant($applicant),
            'employment' => $this->employmentFromApplicant($applicant),
        ];
    }

    /** @return array<string, mixed> */
    public function personalFromApplicant(?Applicant $applicant): array
    {
        return [
            'name' => $applicant?->name,
            'nik' => $applicant?->nik,
            'birth_place' => $applicant?->birth_place,
            'birth_date' => $applicant?->birth_date?->format('Y-m-d'),
            'gender' => $applicant?->gender,
            'address' => $applicant?->address,
            'province' => $applicant?->province,
            'city' => $applicant?->city,
            'district' => $applicant?->district,
            'village' => $applicant?->village,
            'postal_code' => $applicant?->postal_code,
            'phone' => $applicant?->phone,
            'email' => $applicant?->email,
            'education_level' => $applicant?->education_level,
            'education_institution' => $applicant?->institution_name,
        ];
    }

    /** @return array<string, mixed> */
    public function employmentFromApplicant(?Applicant $applicant): array
    {
        $hasWork = filled($applicant?->occupation) || filled($applicant?->institution_name);

        return [
            'status' => $hasWork ? 'employed' : 'unemployed',
            'company_name' => $applicant?->institution_name,
            'position' => $applicant?->position ?: $applicant?->occupation,
            'company_address' => null,
            'company_phone' => null,
            'company_email' => null,
            'business_field' => null,
            'years_worked' => null,
        ];
    }

    private function markDocuments(Apl01Form $form, User $actor): void
    {
        $form->currentDocuments()->get()->each(function (Apl01Document $document) use ($actor): void {
            $document->forceFill(['status' => DocumentStatus::Valid])->save();

            DocumentVerification::create([
                'apl01_document_id' => $document->getKey(),
                'verified_by' => $actor->getKey(),
                'status' => DocumentStatus::Valid,
                'notes' => 'Dokumen diverifikasi bersama formulir APL-01.',
                'verified_at' => now(),
            ]);
        });
    }

    private function recordStatus(Apl01Form $form, FormStatus $status, ?string $notes, User $actor): void
    {
        Apl01Verification::create([
            'apl01_form_id' => $form->getKey(),
            'reviewer_id' => $actor->getKey(),
            'verification_status' => $status,
            'notes' => $notes,
            'reviewed_at' => now(),
        ]);
    }

    private function notify(Apl01Form $form, FormStatus $status, ?string $notes = null): void
    {
        $user = $form->registration?->applicant?->user;

        if (! $user) {
            return;
        }

        $titles = [
            FormStatus::Submitted->value => 'Formulir APL-01 diajukan',
            FormStatus::UnderReview->value => 'Formulir APL-01 sedang ditinjau',
            FormStatus::Revision->value => 'Formulir APL-01 memerlukan revisi',
            FormStatus::Verified->value => 'Formulir APL-01 terverifikasi',
            FormStatus::Rejected->value => 'Formulir APL-01 ditolak',
        ];

        $message = "Status formulir {$form->displayNumber()} menjadi {$status->label()}.";

        if ($notes) {
            $message .= ' Catatan: '.$notes;
        }

        Notification::create([
            'user_id' => $user->getKey(),
            'notifiable_type' => $form->getMorphClass(),
            'notifiable_id' => $form->getKey(),
            'type' => 'apl01.'.$status->value,
            'title' => $titles[$status->value] ?? 'Pembaruan formulir APL-01',
            'message' => $message,
            'channel' => 'database',
            'status' => NotificationStatus::Sent,
            'sent_at' => now(),
            'data' => ['form_number' => $form->form_number, 'status' => $status->value],
        ]);
    }

    /** @param array<string, mixed> $data */
    private function normalizePersonal(array $data): array
    {
        $fields = [
            'name', 'nik', 'birth_place', 'birth_date', 'gender', 'address', 'province',
            'city', 'district', 'village', 'postal_code', 'phone', 'email',
            'education_level', 'education_institution',
        ];

        return collect($fields)
            ->mapWithKeys(fn (string $field): array => [$field => $this->nullable($data[$field] ?? null)])
            ->all();
    }

    /** @param array<string, mixed> $data */
    private function normalizeEmployment(array $data): array
    {
        $fields = [
            'status', 'company_name', 'position', 'company_address', 'company_phone',
            'company_email', 'business_field', 'years_worked',
        ];

        return collect($fields)
            ->mapWithKeys(fn (string $field): array => [$field => $this->nullable($data[$field] ?? null)])
            ->all();
    }

    private function formNumber(Registration $registration): string
    {
        return (string) config('sim_serti.apl01_form_number_prefix', 'APL01')
            .'/'.$registration->registration_number;
    }

    /** @return array<string, mixed> */
    private function auditValues(Apl01Form $form): array
    {
        $personal = $form->personalData();

        return [
            'form_number' => $form->form_number,
            'status' => $form->status->value,
            'purpose' => $form->purpose,
            'name' => $personal['name'] ?? null,
            'nik' => isset($personal['nik']) ? str_repeat('*', max(strlen((string) $personal['nik']) - 4, 0)).substr((string) $personal['nik'], -4) : null,
            'employment_status' => $form->employmentData()['status'] ?? null,
        ];
    }

    private function nullable(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
