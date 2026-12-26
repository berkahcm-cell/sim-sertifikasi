<?php

namespace App\Modules\CertificationAdministration\Services;

use App\Enums\AssessorAssignmentStatus;
use App\Enums\ScheduleStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\CertificationAdministration\Models\AssessmentAdminDocument;
use App\Modules\CertificationAdministration\Models\AssessmentAdminMinute;
use App\Modules\CertificationAdministration\Models\AssessmentAdminPrintLog;
use App\Modules\CertificationAdministration\Support\DocumentType;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\Scheduling\Models\ScheduleAssessor;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use App\Support\Rbac\DataScope;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Scoping terpusat administrasi asesmen.
 *
 * Semua endpoint, filter, dan pencetakan wajib melewati layanan ini agar ID
 * dari browser tidak dapat memperluas akses (anti-IDOR). Superadmin dan
 * Admin LSP melihat seluruh data; Admin TUK hanya TUK miliknya; Asesor hanya
 * jadwal dengan penugasan valid miliknya.
 */
final class AssessmentAdminScopeService
{
    public function __construct(private readonly DataScope $dataScope) {}

    /** @return list<string> */
    public function validAssignmentStatuses(): array
    {
        return [
            AssessorAssignmentStatus::Accepted->value,
            AssessorAssignmentStatus::Confirmed->value,
            AssessorAssignmentStatus::Completed->value,
        ];
    }

    public function isLspWide(User $user): bool
    {
        return $user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminLsp->value]);
    }

    public function isAdminTuk(User $user): bool
    {
        return $user->hasRole(UserRole::AdminTuk->value);
    }

    public function isAssessor(User $user): bool
    {
        return $user->hasRole(UserRole::Asesor->value);
    }

    public function assessorIdFor(User $user): ?int
    {
        return $user->assessor?->getKey();
    }

    public function schedules(User $user): Builder
    {
        $query = AssessmentSchedule::query();

        if ($this->isLspWide($user)) {
            return $query;
        }

        if ($this->isAdminTuk($user)) {
            return $user->tuk_id
                ? $query->where('tuk_id', $user->tuk_id)
                : $this->deny($query);
        }

        if ($this->isAssessor($user)) {
            $assessorId = $this->assessorIdFor($user);

            return $assessorId
                ? $query->whereHas('scheduleAssessors', fn (Builder $q) => $q
                    ->where('assessor_id', $assessorId)
                    ->whereIn('status', $this->validAssignmentStatuses()))
                : $this->deny($query);
        }

        return $this->deny($query);
    }

    public function schedule(User $user, int $scheduleId): AssessmentSchedule
    {
        $schedule = $this->schedules($user)->whereKey($scheduleId)->first();

        abort_if($schedule === null, 404);

        return $schedule;
    }

    public function documents(User $user): Builder
    {
        $query = AssessmentAdminDocument::query();

        if ($this->isLspWide($user)) {
            return $query;
        }

        if ($this->isAdminTuk($user)) {
            return $user->tuk_id
                ? $query->where('tuk_id', $user->tuk_id)
                : $this->deny($query);
        }

        if ($this->isAssessor($user)) {
            $assessorId = $this->assessorIdFor($user);

            if (! $assessorId) {
                return $this->deny($query);
            }

            return $query->where(function (Builder $scope) use ($user, $assessorId): void {
                $scope->where('created_by', $user->getKey())
                    ->orWhere(function (Builder $own) use ($assessorId): void {
                        $own->where(function (Builder $assessor) use ($assessorId): void {
                            $assessor->whereNull('assessor_id')
                                ->orWhere('assessor_id', $assessorId);
                        })->whereHas('schedule', function (Builder $schedule) use ($assessorId): void {
                            $schedule->whereHas('scheduleAssessors', fn (Builder $q) => $q
                                ->where('assessor_id', $assessorId)
                                ->whereIn('status', $this->validAssignmentStatuses()));
                        });
                    });
            });
        }

        return $this->deny($query);
    }

    public function document(User $user, int $documentId): AssessmentAdminDocument
    {
        $document = $this->documents($user)->with(['schedule', 'tuk', 'scheme', 'assessor'])->whereKey($documentId)->first();

        abort_if($document === null, 404);

        return $document;
    }

    public function printLogs(User $user): Builder
    {
        $query = AssessmentAdminPrintLog::query();

        if ($this->isLspWide($user)) {
            return $query;
        }

        if ($this->isAdminTuk($user)) {
            return $user->tuk_id
                ? $query->where('tuk_id', $user->tuk_id)
                : $this->deny($query);
        }

        if ($this->isAssessor($user)) {
            $assessorId = $this->assessorIdFor($user);

            if (! $assessorId) {
                return $this->deny($query);
            }

            return $query->where(function (Builder $scope) use ($user, $assessorId): void {
                $scope->where('printed_by', $user->getKey())
                    ->orWhere(function (Builder $own) use ($assessorId): void {
                        $own->where(function (Builder $assessor) use ($assessorId): void {
                            $assessor->whereNull('assessor_id')->orWhere('assessor_id', $assessorId);
                        })->whereHas('schedule', function (Builder $schedule) use ($assessorId): void {
                            $schedule->whereHas('scheduleAssessors', fn (Builder $q) => $q
                                ->where('assessor_id', $assessorId)
                                ->whereIn('status', $this->validAssignmentStatuses()));
                        });
                    });
            });
        }

        return $this->deny($query);
    }

    public function minutes(User $user): Builder
    {
        $scheduleIds = $this->schedules($user)->select('id');

        return AssessmentAdminMinute::query()->whereIn('assessment_schedule_id', $scheduleIds);
    }

    public function assignment(User $user, int $assignmentId): ScheduleAssessor
    {
        $query = ScheduleAssessor::query()
            ->whereIn('status', $this->validAssignmentStatuses())
            ->whereIn('assessment_schedule_id', $this->schedules($user)->select('id'));

        if ($this->isAssessor($user)) {
            $assessorId = $this->assessorIdFor($user);
            abort_unless($assessorId !== null, 404);
            $query->where('assessor_id', $assessorId);
        }

        $assignment = $query->whereKey($assignmentId)->first();

        abort_if($assignment === null, 404);

        return $assignment->load(['schedule.scheme', 'schedule.tuk', 'schedule.mitra', 'assessor.user']);
    }

    public function result(User $user, int $resultId): AssessmentResult
    {
        $result = $this->dataScope->assessmentResults($user)->whereKey($resultId)->first();

        abort_if($result === null, 404);

        return $result;
    }

    public function decision(User $user, int $decisionId): CertificationDecision
    {
        $decision = $this->dataScope->certificationDecisions($user)->whereKey($decisionId)->first();

        abort_if($decision === null, 404);

        return $decision;
    }

    public function registration(User $user, int $registrationId): Registration
    {
        $registration = $this->dataScope->registrations($user)->whereKey($registrationId)->first();

        abort_if($registration === null, 404);

        return $registration;
    }

    public function execution(User $user, int $executionId): Assessment
    {
        $execution = $this->dataScope->assessments($user)->whereKey($executionId)->first();

        abort_if($execution === null, 404);

        return $execution;
    }

    /**
     * Filter tervalidasi. ID di luar scope ditolak dengan 422.
     *
     * @return array{date_from: string, date_to: string, scheme_id: ?int, mitra_id: ?int, tuk_id: ?int, assessor_id: ?int, status: ?string}
     */
    public function filters(User $user, array $input, bool $defaultPeriod = true): array
    {
        $rules = [
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'scheme_id' => ['nullable', 'integer', 'min:1'],
            'mitra_id' => ['nullable', 'integer', 'min:1'],
            'tuk_id' => ['nullable', 'integer', 'min:1'],
            'assessor_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'string', 'in:'.implode(',', ScheduleStatus::values())],
        ];

        $validator = Validator::make($input, $rules);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $data = $validator->validated();

        $today = $this->today();
        $dateFrom = $data['date_from'] ?? ($defaultPeriod ? $today->subDays(30)->toDateString() : null);
        $dateTo = $data['date_to'] ?? ($defaultPeriod ? $today->addDays(30)->toDateString() : null);

        if ($dateFrom && $dateTo && $dateFrom > $dateTo) {
            throw ValidationException::withMessages([
                'date_to' => 'Tanggal akhir harus sama atau setelah tanggal awal.',
            ]);
        }

        foreach (['scheme_id' => Scheme::class, 'mitra_id' => Mitra::class, 'tuk_id' => Tuk::class, 'assessor_id' => Assessor::class] as $key => $model) {
            $id = isset($data[$key]) ? (int) $data[$key] : null;

            if (! $id) {
                continue;
            }

            $allowed = match ($key) {
                'scheme_id' => $this->dataScope->schemes($user),
                'mitra_id' => $this->dataScope->mitras($user),
                'tuk_id' => $this->dataScope->tuks($user),
                'assessor_id' => $this->dataScope->assessors($user),
            };

            if (! $allowed->whereKey($id)->exists()) {
                throw ValidationException::withMessages([
                    $key => 'Pilihan filter berada di luar lingkup akses Anda.',
                ]);
            }
        }

        return [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'scheme_id' => isset($data['scheme_id']) ? (int) $data['scheme_id'] : null,
            'mitra_id' => isset($data['mitra_id']) ? (int) $data['mitra_id'] : null,
            'tuk_id' => isset($data['tuk_id']) ? (int) $data['tuk_id'] : null,
            'assessor_id' => isset($data['assessor_id']) ? (int) $data['assessor_id'] : null,
            'status' => $data['status'] ?? null,
        ];
    }

    /**
     * Terapkan filter jadwal (scope + opsi).
     *
     * @param  array<string, mixed>  $filters
     */
    public function applyScheduleFilters(Builder $query, array $filters): Builder
    {
        $query
            ->when($filters['date_from'] ?? null, fn (Builder $q, $date) => $q->whereDate('assessment_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $q, $date) => $q->whereDate('assessment_date', '<=', $date))
            ->when($filters['scheme_id'] ?? null, fn (Builder $q, $id) => $q->where('scheme_id', $id))
            ->when($filters['mitra_id'] ?? null, fn (Builder $q, $id) => $q->where('mitra_id', $id))
            ->when($filters['tuk_id'] ?? null, fn (Builder $q, $id) => $q->where('tuk_id', $id))
            ->when($filters['status'] ?? null, fn (Builder $q, $status) => $q->where('status', $status))
            ->when($filters['assessor_id'] ?? null, fn (Builder $q, $id) => $q->whereHas('scheduleAssessors', fn (Builder $a) => $a
                ->where('assessor_id', $id)
                ->whereIn('status', $this->validAssignmentStatuses())));

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function applyPeriod(Builder $query, array $filters, string $column = 'created_at'): Builder
    {
        return $query
            ->when($filters['date_from'] ?? null, fn (Builder $q, $date) => $q->whereDate($column, '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $q, $date) => $q->whereDate($column, '<=', $date));
    }

    /**
     * @return array{schemes: Collection, mitras: Collection, tuks: Collection, assessors: Collection}
     */
    public function options(User $user): array
    {
        return [
            'schemes' => $this->dataScope->schemes($user)->orderBy('name')->get(),
            'mitras' => $this->dataScope->mitras($user)->orderBy('name')->get(),
            'tuks' => $this->dataScope->tuks($user)->orderBy('name')->get(),
            'assessors' => $this->dataScope->assessors($user)->orderBy('name')->get(),
        ];
    }

    public function today(): CarbonImmutable
    {
        return CarbonImmutable::now(config('sim_serti.assessment_admin.timezone', 'Asia/Jakarta'))->startOfDay();
    }

    public function typeLabel(string $type): string
    {
        return DocumentType::tryFrom($type)?->label() ?? $type;
    }

    public function dataScope(): DataScope
    {
        return $this->dataScope;
    }

    private function deny(Builder $query): Builder
    {
        return $query->whereRaw('1 = 0');
    }
}
