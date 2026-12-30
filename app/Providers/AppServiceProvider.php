<?php

namespace App\Providers;

use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Applicants\Models\ApplicantIdentityChangeRequest;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\Assessment\Models\AssessorRecommendation;
use App\Modules\AssessmentResults\Models\AssessmentResultDetail;
use App\Modules\AssessmentResults\Models\AssessmentResultEvidence;
use App\Modules\AssessmentResults\Models\AssessmentResultHistory;
use App\Modules\AssessmentResults\Models\AssessmentResultReview;
use App\Modules\BackupRestore\Console\Commands\PruneBackupsCommand;
use App\Modules\BackupRestore\Console\Commands\RunDueBackupsCommand;
use App\Modules\BackupRestore\Models\BackupRecord;
use App\Modules\BackupRestore\Policies\BackupPolicy;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificateTemplate;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\CertificationAdministration\Models\AssessmentAdminDocument;
use App\Modules\CertificationAdministration\Models\AssessmentAdminMinute;
use App\Modules\CertificationAdministration\Models\AssessmentAdminTemplate;
use App\Modules\CertificationAdministration\Policies\AssessmentAdminDocumentPolicy;
use App\Modules\CertificationAdministration\Policies\AssessmentAdminMinutePolicy;
use App\Modules\CertificationAdministration\Policies\AssessmentAdminTemplatePolicy;
use App\Modules\CertificationDecisions\Models\CertificationDecisionApproval;
use App\Modules\CertificationDecisions\Models\CertificationDecisionHistory;
use App\Modules\CertificationDecisions\Models\CertificationDecisionReview;
use App\Modules\Notifications\Observers\CertificateObserver;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentChecklist;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentRecord;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentTemplate;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalReportPackage;
use App\Modules\PhysicalCertificationAdministration\Policies\PhysicalDocumentChecklistPolicy;
use App\Modules\PhysicalCertificationAdministration\Policies\PhysicalDocumentPolicy;
use App\Modules\PhysicalCertificationAdministration\Policies\PhysicalDocumentTemplatePolicy;
use App\Modules\PhysicalCertificationAdministration\Policies\PhysicalReportPackagePolicy;
use App\Modules\PaymentManagement\Models\Payment;
use App\Modules\PublicPortal\Models\PublicAnnouncement;
use App\Modules\PublicPortal\Models\PublicBanner;
use App\Modules\PublicPortal\Models\PublicFaq;
use App\Modules\PublicPortal\Models\PublicGuide;
use App\Modules\PublicPortal\Policies\PublicContentPolicy;
use App\Modules\Payments\Models\CertificationFee;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Payments\Models\InvoiceHistory;
use App\Modules\Payments\Models\PaymentHistory;
use App\Modules\Payments\Models\PaymentProof;
use App\Modules\Payments\Models\PaymentSetting;
use App\Modules\Registration\Models\Apl01Document;
use App\Modules\Registration\Models\Apl01Form;
use App\Modules\Registration\Models\Apl01Requirement;
use App\Modules\Registration\Models\Apl02Form;
use App\Modules\Registration\Models\DocumentVerification;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\Scheduling\Models\ScheduleApplicant;
use App\Modules\Scheduling\Models\ScheduleAssessor;
use App\Modules\SchemeManagement\Models\AssessmentInstrument;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use App\Modules\WhatsAppNotification\Console\Commands\PruneWhatsAppLogsCommand;
use App\Modules\WhatsAppNotification\Models\WhatsAppMessageTemplate;
use App\Modules\WhatsAppNotification\Models\WhatsAppNotificationLog;
use App\Modules\WhatsAppNotification\Policies\WhatsAppPolicy;
use App\Policies\Apl01FormPolicy;
use App\Policies\Apl01RequirementPolicy;
use App\Policies\Apl02FormPolicy;
use App\Policies\ApplicantPolicy;
use App\Policies\AssessmentInstrumentPolicy;
use App\Policies\AssessmentPolicy;
use App\Policies\AssessmentResultPolicy;
use App\Policies\AssessmentSchedulePolicy;
use App\Policies\AssessorPolicy;
use App\Policies\CertificatePolicy;
use App\Policies\CertificateTemplatePolicy;
use App\Policies\CertificationDecisionPolicy;
use App\Policies\CertificationFeePolicy;
use App\Policies\CompetencyUnitPolicy;
use App\Policies\InvoicePolicy;
use App\Policies\MitraPolicy;
use App\Policies\PaymentPolicy;
use App\Policies\PaymentSettingPolicy;
use App\Policies\RegistrationPolicy;
use App\Policies\ScheduleAssessorPolicy;
use App\Policies\SchemePolicy;
use App\Policies\TukPolicy;
use App\Policies\UserPolicy;
use App\Services\Dashboard\DashboardCache;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));
        Paginator::useBootstrapFive();

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Mitra::class, MitraPolicy::class);
        Gate::policy(Tuk::class, TukPolicy::class);
        Gate::policy(Assessor::class, AssessorPolicy::class);
        Gate::policy(Scheme::class, SchemePolicy::class);
        Gate::policy(CompetencyUnit::class, CompetencyUnitPolicy::class);
        Gate::policy(Registration::class, RegistrationPolicy::class);
        Gate::policy(Apl01Form::class, Apl01FormPolicy::class);
        Gate::policy(Apl01Requirement::class, Apl01RequirementPolicy::class);
        Gate::policy(Apl02Form::class, Apl02FormPolicy::class);
        Gate::policy(Assessment::class, AssessmentPolicy::class);
        Gate::policy(AssessmentResult::class, AssessmentResultPolicy::class);
        Gate::policy(AssessmentInstrument::class, AssessmentInstrumentPolicy::class);
        Gate::policy(AssessmentSchedule::class, AssessmentSchedulePolicy::class);
        Gate::policy(ScheduleAssessor::class, ScheduleAssessorPolicy::class);
        Gate::policy(Certificate::class, CertificatePolicy::class);
        Gate::policy(CertificateTemplate::class, CertificateTemplatePolicy::class);
        Gate::policy(CertificationDecision::class, CertificationDecisionPolicy::class);
        Gate::policy(CertificationFee::class, CertificationFeePolicy::class);
        Gate::policy(Invoice::class, InvoicePolicy::class);
        Gate::policy(Payment::class, PaymentPolicy::class);
        Gate::policy(PaymentSetting::class, PaymentSettingPolicy::class);
        Gate::policy(Applicant::class, ApplicantPolicy::class);
        Gate::policy(ApplicantIdentityChangeRequest::class, ApplicantPolicy::class);
        Gate::policy(AssessmentAdminDocument::class, AssessmentAdminDocumentPolicy::class);
        Gate::policy(AssessmentAdminTemplate::class, AssessmentAdminTemplatePolicy::class);
        Gate::policy(AssessmentAdminMinute::class, AssessmentAdminMinutePolicy::class);
        Gate::policy(PhysicalDocumentRecord::class, PhysicalDocumentPolicy::class);
        Gate::policy(PhysicalDocumentTemplate::class, PhysicalDocumentTemplatePolicy::class);
        Gate::policy(PhysicalReportPackage::class, PhysicalReportPackagePolicy::class);
        Gate::policy(PhysicalDocumentChecklist::class, PhysicalDocumentChecklistPolicy::class);
        Gate::policy(BackupRecord::class, BackupPolicy::class);
        Gate::policy(PublicGuide::class, PublicContentPolicy::class);
        Gate::policy(PublicFaq::class, PublicContentPolicy::class);
        Gate::policy(PublicAnnouncement::class, PublicContentPolicy::class);
        Gate::policy(PublicBanner::class, PublicContentPolicy::class);
        Gate::policy(WhatsAppNotificationLog::class, WhatsAppPolicy::class);
        Gate::policy(WhatsAppMessageTemplate::class, WhatsAppPolicy::class);

        Certificate::observe(CertificateObserver::class);

        RateLimiter::for('certificate-verification', function (Request $request): Limit {
            $maxAttempts = max(1, (int) config('sim_serti.certificate_verification_rate_limit', 30));

            return Limit::perMinute($maxAttempts)->by($request->ip());
        });

        RateLimiter::for('asesi-registration', function (Request $request): Limit {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('asesor-registration', function (Request $request): Limit {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('account-activation', function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->ip());
        });

        $this->registerDashboardCacheInvalidation();

        if ($this->app->runningInConsole()) {
            $this->commands([
                RunDueBackupsCommand::class,
                PruneBackupsCommand::class,
                PruneWhatsAppLogsCommand::class,
            ]);
        }
    }

    /**
     * Bump the dashboard cache version whenever a dashboard source model is
     * written. This keeps role-scoped statistics fresh without shared keys.
     */
    private function registerDashboardCacheInvalidation(): void
    {
        $models = [
            User::class,
            Mitra::class,
            Tuk::class,
            Scheme::class,
            Assessor::class,
            Applicant::class,
            Registration::class,
            Apl01Form::class,
            Apl01Requirement::class,
            Apl01Document::class,
            DocumentVerification::class,
            Apl02Form::class,
            AssessmentSchedule::class,
            ScheduleApplicant::class,
            ScheduleAssessor::class,
            Assessment::class,
            AssessmentResult::class,
            AssessorRecommendation::class,
            AssessmentResultDetail::class,
            AssessmentResultEvidence::class,
            AssessmentResultHistory::class,
            AssessmentResultReview::class,
            CertificationDecision::class,
            CertificationDecisionReview::class,
            CertificationDecisionHistory::class,
            CertificationDecisionApproval::class,
            Certificate::class,
            CertificationFee::class,
            Invoice::class,
            InvoiceHistory::class,
            Payment::class,
            PaymentHistory::class,
            PaymentProof::class,
            PaymentSetting::class,
        ];

        foreach ($models as $model) {
            $model::saved(static fn () => app(DashboardCache::class)->touch());
            $model::deleted(static fn () => app(DashboardCache::class)->touch());
        }
    }
}
