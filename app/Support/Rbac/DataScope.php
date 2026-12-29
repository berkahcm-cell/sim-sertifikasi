<?php

namespace App\Support\Rbac;

use App\Enums\CertificationFeeStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\PaymentManagement\Models\Payment;
use App\Modules\Payments\Models\CertificationFee;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Payments\Models\PaymentProof;
use App\Modules\Payments\Models\PaymentSetting;
use App\Modules\Registration\Models\Apl01Form;
use App\Modules\Registration\Models\Apl02Form;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\Scheduling\Models\ScheduleAssessor;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use Illuminate\Database\Eloquent\Builder;

/**
 * Server-side data scoping for tenant-bound roles.
 *
 * Every query that exposes operational data must start from these builders
 * (or an equivalent explicit constraint). Policies use the same scopes so an
 * ID supplied by the browser can never widen access.
 */
class DataScope
{
    public function registrations(User $user): Builder
    {
        $query = Registration::query();

        if ($this->hasLspWideAccess($user)) {
            return $query;
        }

        if ($user->hasRole(UserRole::AdminMitra->value)) {
            return $user->mitra_id
                ? $query->where('mitra_id', $user->mitra_id)
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::AdminTuk->value)) {
            return $user->tuk_id
                ? $query->where('tuk_id', $user->tuk_id)
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::Asesor->value)) {
            $assessorId = $user->assessor?->getKey();

            return $assessorId
                ? $query->where(function (Builder $query) use ($assessorId): void {
                    $query->whereHas('assessments', fn (Builder $q) => $q->where('assessor_id', $assessorId))
                        ->orWhereHas('scheduleApplicants.schedule.scheduleAssessors', fn (Builder $q) => $q->where('assessor_id', $assessorId));
                })
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::Asesi->value)) {
            return $query->whereHas('applicant', fn (Builder $q) => $q->where('user_id', $user->getKey()));
        }

        return $this->deny($query);
    }

    public function apl01Forms(User $user): Builder
    {
        $query = Apl01Form::query();

        if ($this->hasLspWideAccess($user)) {
            return $query;
        }

        if ($user->hasRole(UserRole::AdminMitra->value)) {
            return $user->mitra_id
                ? $query->whereHas('registration', fn (Builder $q) => $q->where('mitra_id', $user->mitra_id))
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::AdminTuk->value)) {
            return $user->tuk_id
                ? $query->whereHas('registration', fn (Builder $q) => $q->where('tuk_id', $user->tuk_id))
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::Asesor->value)) {
            $assessorId = $user->assessor?->getKey();

            return $assessorId
                ? $query->whereHas('registration', function (Builder $q) use ($assessorId): void {
                    $q->whereHas('assessments', fn (Builder $assessment) => $assessment->where('assessor_id', $assessorId))
                        ->orWhereHas('scheduleApplicants.schedule.scheduleAssessors', fn (Builder $assessor) => $assessor->where('assessor_id', $assessorId));
                })
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::Asesi->value)) {
            return $query->whereHas('registration.applicant', fn (Builder $q) => $q->where('user_id', $user->getKey()));
        }

        return $this->deny($query);
    }

    public function apl02Forms(User $user): Builder
    {
        $query = Apl02Form::query();

        if ($this->hasLspWideAccess($user)) {
            return $query;
        }

        if ($user->hasRole(UserRole::AdminMitra->value)) {
            return $user->mitra_id
                ? $query->whereHas('registration', fn (Builder $q) => $q->where('mitra_id', $user->mitra_id))
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::AdminTuk->value)) {
            return $user->tuk_id
                ? $query->whereHas('registration', fn (Builder $q) => $q->where('tuk_id', $user->tuk_id))
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::Asesor->value)) {
            $assessorId = $user->assessor?->getKey();

            return $assessorId
                ? $query->whereHas('registration', function (Builder $q) use ($assessorId): void {
                    $q->whereHas('assessments', fn (Builder $assessment) => $assessment->where('assessor_id', $assessorId))
                        ->orWhereHas('scheduleApplicants.schedule.scheduleAssessors', fn (Builder $assessor) => $assessor->where('assessor_id', $assessorId));
                })
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::Asesi->value)) {
            return $query->whereHas('registration.applicant', fn (Builder $q) => $q->where('user_id', $user->getKey()));
        }

        return $this->deny($query);
    }

    public function assessments(User $user): Builder
    {
        $query = Assessment::query();

        if ($this->hasLspWideAccess($user)) {
            return $query;
        }

        if ($user->hasRole(UserRole::AdminMitra->value)) {
            return $user->mitra_id
                ? $query->whereHas('registration', fn (Builder $q) => $q->where('mitra_id', $user->mitra_id))
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::AdminTuk->value)) {
            return $user->tuk_id
                ? $query->whereHas('registration', fn (Builder $q) => $q->where('tuk_id', $user->tuk_id))
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::Asesor->value)) {
            $assessorId = $user->assessor?->getKey();

            return $assessorId
                ? $query->where(function (Builder $query) use ($assessorId): void {
                    $query->where('assessor_id', $assessorId)
                        ->orWhereHas('schedule.scheduleAssessors', fn (Builder $q) => $q->where('assessor_id', $assessorId));
                })
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::Asesi->value)) {
            return $query->whereHas('registration.applicant', fn (Builder $q) => $q->where('user_id', $user->getKey()));
        }

        return $this->deny($query);
    }

    /**
     * Laporan hasil asesmen (Sprint 18) mengikuti scoping pelaksanaan asesmen.
     */
    public function assessmentResults(User $user): Builder
    {
        $executionIds = $this->assessments($user)->select('id');

        return AssessmentResult::query()
            ->where(function (Builder $query) use ($executionIds): void {
                $query->whereIn('assessment_execution_id', $executionIds)
                    ->orWhereIn('assessment_id', $executionIds);
            });
    }

    /**
     * Keputusan sertifikasi (Sprint 19) mengikuti kewenangan atas pendaftaran
     * dan pelaksanaan asesmen. Mitra/TUK hanya melihat keputusan pada
     * pendaftaran miliknya; Asesor hanya pada pendaftaran yang ditugaskan;
     * Asesi hanya keputusan miliknya sendiri.
     */
    public function certificationDecisions(User $user): Builder
    {
        $query = CertificationDecision::query();

        if ($this->hasLspWideAccess($user)) {
            return $query;
        }

        if ($user->hasRole(UserRole::AdminMitra->value)) {
            return $user->mitra_id
                ? $query->whereHas('registration', fn (Builder $q) => $q->where('mitra_id', $user->mitra_id))
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::AdminTuk->value)) {
            return $user->tuk_id
                ? $query->whereHas('registration', fn (Builder $q) => $q->where('tuk_id', $user->tuk_id))
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::Asesor->value)) {
            $assessorId = $user->assessor?->getKey();

            return $assessorId
                ? $query->whereHas('registration', function (Builder $q) use ($assessorId): void {
                    $q->whereHas('assessments', function (Builder $assessment) use ($assessorId): void {
                        $assessment->where('assessor_id', $assessorId)
                            ->orWhere('lead_assessor_id', $assessorId);
                    })->orWhereHas('scheduleApplicants.schedule.scheduleAssessors', fn (Builder $s) => $s->where('assessor_id', $assessorId));
                })
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::Asesi->value)) {
            return $query->whereHas('registration.applicant', fn (Builder $q) => $q->where('user_id', $user->getKey()));
        }

        return $this->deny($query);
    }

    public function certificates(User $user): Builder
    {
        $query = Certificate::query();

        if ($this->hasLspWideAccess($user)) {
            return $query;
        }

        if ($user->hasRole(UserRole::AdminMitra->value)) {
            return $user->mitra_id
                ? $query->whereHas('registration', fn (Builder $q) => $q->where('mitra_id', $user->mitra_id))
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::AdminTuk->value)) {
            return $user->tuk_id
                ? $query->whereHas('registration', fn (Builder $q) => $q->where('tuk_id', $user->tuk_id))
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::Asesor->value)) {
            $assessorId = $user->assessor?->getKey();

            return $assessorId
                ? $query->whereHas('registration', function (Builder $q) use ($assessorId): void {
                    $q->whereHas('assessments', function (Builder $assessment) use ($assessorId): void {
                        $assessment->where('assessor_id', $assessorId)
                            ->orWhere('lead_assessor_id', $assessorId);
                    })->orWhereHas('scheduleApplicants.schedule.scheduleAssessors', fn (Builder $s) => $s->where('assessor_id', $assessorId));
                })
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::Asesi->value)) {
            return $query->where(function (Builder $query) use ($user): void {
                $query->whereHas('applicant', fn (Builder $q) => $q->where('user_id', $user->getKey()))
                    ->orWhereHas('registration.applicant', fn (Builder $q) => $q->where('user_id', $user->getKey()));
            });
        }

        return $this->deny($query);
    }

    public function applicants(User $user): Builder
    {
        $query = Applicant::query();

        if ($this->hasLspWideAccess($user)) {
            return $query;
        }

        if ($user->hasRole(UserRole::AdminMitra->value)) {
            return $user->mitra_id
                ? $query->whereHas('registrations', fn (Builder $q) => $q->where('mitra_id', $user->mitra_id))
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::AdminTuk->value)) {
            return $user->tuk_id
                ? $query->whereHas('registrations', fn (Builder $q) => $q->where('tuk_id', $user->tuk_id))
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::Asesor->value)) {
            $assessorId = $user->assessor?->getKey();

            return $assessorId
                ? $query->whereHas('registrations', function (Builder $q) use ($assessorId): void {
                    $q->whereHas('assessments', fn (Builder $a) => $a->where('assessor_id', $assessorId))
                        ->orWhereHas('scheduleApplicants.schedule.scheduleAssessors', fn (Builder $s) => $s->where('assessor_id', $assessorId));
                })
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::Asesi->value)) {
            return $query->where('user_id', $user->getKey());
        }

        return $this->deny($query);
    }

    public function schedules(User $user): Builder
    {
        $query = AssessmentSchedule::query();

        if ($this->hasLspWideAccess($user)) {
            return $query;
        }

        if ($user->hasRole(UserRole::AdminMitra->value)) {
            return $user->mitra_id
                ? $query->where(function (Builder $q) use ($user): void {
                    $q->where('mitra_id', $user->mitra_id)
                        ->orWhereHas('scheduleApplicants.registration', fn (Builder $r) => $r->where('mitra_id', $user->mitra_id));
                })
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::AdminTuk->value)) {
            return $user->tuk_id
                ? $query->where('tuk_id', $user->tuk_id)
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::Asesor->value)) {
            $assessorId = $user->assessor?->getKey();

            return $assessorId
                ? $query->whereHas('scheduleAssessors', fn (Builder $q) => $q->where('assessor_id', $assessorId))
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::Asesi->value)) {
            return $query->whereHas('scheduleApplicants.registration.applicant', fn (Builder $q) => $q->where('user_id', $user->getKey()));
        }

        return $this->deny($query);
    }

    /**
     * Penugasan asesor mengikuti kewenangan atas jadwal induk.
     */
    public function scheduleAssignments(User $user): Builder
    {
        $query = ScheduleAssessor::query();

        if ($this->hasLspWideAccess($user)) {
            return $query;
        }

        if ($user->hasRole(UserRole::AdminMitra->value)) {
            return $user->mitra_id
                ? $query->whereHas('schedule', fn (Builder $q) => $q->where('mitra_id', $user->mitra_id))
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::AdminTuk->value)) {
            return $user->tuk_id
                ? $query->whereHas('schedule', fn (Builder $q) => $q->where('tuk_id', $user->tuk_id))
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::Asesor->value)) {
            $assessorId = $user->assessor?->getKey();

            return $assessorId
                ? $query->where('assessor_id', $assessorId)
                : $this->deny($query);
        }

        return $this->deny($query);
    }

    /**
     * Tarif sertifikasi dikelola Admin LSP; Mitra hanya dapat melihat tarif
     * yang berlaku untuk mitranya (termasuk tarif global) bila diberi akses.
     */
    public function certificationFees(User $user): Builder
    {
        $query = CertificationFee::query();

        if ($this->hasLspWideAccess($user)) {
            return $query;
        }

        if ($user->hasRole(UserRole::AdminMitra->value)) {
            return $user->mitra_id
                ? $query->where(function (Builder $q) use ($user): void {
                    $q->whereNull('mitra_id')->orWhere('mitra_id', $user->mitra_id);
                })
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::Asesi->value)) {
            return $query->where('status', CertificationFeeStatus::Active->value);
        }

        return $this->deny($query);
    }

    /**
     * Invoice mengikuti kewenangan pendaftaran: Admin Mitra hanya invoice
     * mitranya, Admin TUK hanya invoice TUK-nya, Asesi hanya miliknya.
     */
    public function invoices(User $user): Builder
    {
        $query = Invoice::query();

        if ($this->hasLspWideAccess($user)) {
            return $query;
        }

        if ($user->hasRole(UserRole::AdminMitra->value)) {
            return $user->mitra_id
                ? $query->where(function (Builder $q) use ($user): void {
                    $q->where('mitra_id', $user->mitra_id)
                        ->orWhereHas('registration', fn (Builder $r) => $r->where('mitra_id', $user->mitra_id));
                })
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::AdminTuk->value)) {
            return $user->tuk_id
                ? $query->where(function (Builder $q) use ($user): void {
                    $q->where('tuk_id', $user->tuk_id)
                        ->orWhereHas('registration', fn (Builder $r) => $r->where('tuk_id', $user->tuk_id));
                })
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::Asesi->value)) {
            return $query->where(function (Builder $q) use ($user): void {
                $q->whereHas('applicant', fn (Builder $a) => $a->where('user_id', $user->getKey()))
                    ->orWhereHas('registration.applicant', fn (Builder $a) => $a->where('user_id', $user->getKey()));
            });
        }

        return $this->deny($query);
    }

    /**
     * Pembayaran mengikuti invoice/ pendaftaran induk. Asesor tidak memiliki
     * akses ke data keuangan.
     */
    public function payments(User $user): Builder
    {
        $query = Payment::query();

        if ($this->hasLspWideAccess($user)) {
            return $query;
        }

        if ($user->hasRole(UserRole::AdminMitra->value)) {
            return $user->mitra_id
                ? $query->where(function (Builder $q) use ($user): void {
                    $q->whereHas('invoice', function (Builder $i) use ($user): void {
                        $i->where('mitra_id', $user->mitra_id)
                            ->orWhereHas('registration', fn (Builder $r) => $r->where('mitra_id', $user->mitra_id));
                    })->orWhereHas('registration', fn (Builder $r) => $r->where('mitra_id', $user->mitra_id));
                })
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::AdminTuk->value)) {
            return $user->tuk_id
                ? $query->where(function (Builder $q) use ($user): void {
                    $q->whereHas('invoice', function (Builder $i) use ($user): void {
                        $i->where('tuk_id', $user->tuk_id)
                            ->orWhereHas('registration', fn (Builder $r) => $r->where('tuk_id', $user->tuk_id));
                    })->orWhereHas('registration', fn (Builder $r) => $r->where('tuk_id', $user->tuk_id));
                })
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::Asesi->value)) {
            return $query->where(function (Builder $q) use ($user): void {
                $q->whereHas('applicant', fn (Builder $a) => $a->where('user_id', $user->getKey()))
                    ->orWhereHas('registration.applicant', fn (Builder $a) => $a->where('user_id', $user->getKey()));
            });
        }

        return $this->deny($query);
    }

    public function paymentProofs(User $user): Builder
    {
        return PaymentProof::query()->whereHas('payment', function (Builder $query) use ($user): void {
            $query->whereIn('id', $this->payments($user)->select('id'));
        });
    }

    public function paymentSettings(User $user): Builder
    {
        $query = PaymentSetting::query();

        if ($this->hasLspWideAccess($user)) {
            return $query;
        }

        return $this->deny($query);
    }

    public function mitras(User $user): Builder
    {
        $query = Mitra::query();

        if ($this->hasLspWideAccess($user)) {
            return $query;
        }

        if ($user->hasRole(UserRole::AdminMitra->value) && $user->mitra_id) {
            return $query->whereKey($user->mitra_id);
        }

        if ($user->hasRole(UserRole::AdminTuk->value) && $user->tuk_id) {
            $mitraId = $user->tuk?->mitra_id;

            return $mitraId ? $query->whereKey($mitraId) : $this->deny($query);
        }

        return $this->deny($query);
    }

    public function tuks(User $user): Builder
    {
        $query = Tuk::query();

        if ($this->hasLspWideAccess($user)) {
            return $query;
        }

        if ($user->hasRole(UserRole::AdminTuk->value) && $user->tuk_id) {
            return $query->whereKey($user->tuk_id);
        }

        if ($user->hasRole(UserRole::AdminMitra->value) && $user->mitra_id) {
            return $query->where('mitra_id', $user->mitra_id);
        }

        if ($user->hasRole(UserRole::Asesor->value)) {
            $assessorId = $user->assessor?->getKey();

            return $assessorId
                ? $query->where(function (Builder $query) use ($assessorId): void {
                    $query->whereHas('assessmentSchedules.scheduleAssessors', fn (Builder $q) => $q->where('assessor_id', $assessorId))
                        ->orWhereHas('registrations.assessments', fn (Builder $q) => $q->where('assessor_id', $assessorId));
                })
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::Asesi->value)) {
            return $query->whereHas('registrations.applicant', fn (Builder $q) => $q->where('user_id', $user->getKey()));
        }

        return $this->deny($query);
    }

    public function assessors(User $user): Builder
    {
        $query = Assessor::query();

        if ($this->hasLspWideAccess($user)) {
            return $query;
        }

        if ($user->hasRole(UserRole::AdminMitra->value) && $user->mitra_id) {
            return $query->where('mitra_id', $user->mitra_id);
        }

        if ($user->hasRole(UserRole::AdminTuk->value) && $user->tuk_id) {
            return $query->where('tuk_id', $user->tuk_id);
        }

        if ($user->hasRole(UserRole::Asesor->value)) {
            return $query->where('user_id', $user->getKey());
        }

        return $this->deny($query);
    }

    /**
     * Skema bersifat global untuk LSP. Asesor hanya melihat skema yang
     * kewenangannya masih aktif, sedangkan Asesi hanya melihat skema yang
     * sudah dipublikasikan dan masih berlaku untuk pendaftaran.
     */
    public function schemes(User $user): Builder
    {
        $query = Scheme::query();

        if ($this->hasLspWideAccess($user)) {
            return $query;
        }

        if ($user->hasRole(UserRole::Asesor->value)) {
            $assessorId = $user->assessor?->getKey();

            return $assessorId
                ? $query->whereHas('assessorSchemes', function (Builder $query) use ($assessorId): void {
                    $query->where('assessor_id', $assessorId)
                        ->where('is_active', true)
                        ->where(function (Builder $query): void {
                            $query->whereNull('expires_at')
                                ->orWhereDate('expires_at', '>=', now()->toDateString());
                        });
                })
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::Asesi->value)) {
            return $query->published();
        }

        return $this->deny($query);
    }

    /**
     * Unit kompetensi mengikuti skema induk. Asesor hanya melihat unit pada
     * skema yang kewenangannya masih aktif, Asesi hanya unit pada skema yang
     * pernah/sedang ia daftarkan. Admin Mitra dan Admin TUK tidak memiliki
     * akses master unit kompetensi LSP.
     */
    public function competencyUnits(User $user): Builder
    {
        $query = CompetencyUnit::query();

        if ($this->hasLspWideAccess($user)) {
            return $query;
        }

        if ($user->hasRole(UserRole::Asesor->value)) {
            $assessorId = $user->assessor?->getKey();

            return $assessorId
                ? $query->whereHas('scheme.assessorSchemes', function (Builder $query) use ($assessorId): void {
                    $query->where('assessor_id', $assessorId)
                        ->where('is_active', true)
                        ->where(function (Builder $query): void {
                            $query->whereNull('expires_at')
                                ->orWhereDate('expires_at', '>=', now()->toDateString());
                        });
                })
                : $this->deny($query);
        }

        if ($user->hasRole(UserRole::Asesi->value)) {
            return $query->whereHas('scheme.registrations.applicant', function (Builder $query) use ($user): void {
                $query->where('user_id', $user->getKey());
            });
        }

        return $this->deny($query);
    }

    private function hasLspWideAccess(User $user): bool
    {
        return $user->hasAnyRole([
            UserRole::Superadmin->value,
            UserRole::AdminLsp->value,
            UserRole::Direktur->value,
        ]);
    }

    private function deny(Builder $query): Builder
    {
        return $query->whereRaw('1 = 0');
    }
}
