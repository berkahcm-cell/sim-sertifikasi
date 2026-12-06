<?php

namespace App\Providers;

use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Certification\Models\Certificate;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\TUKManagement\Models\Tuk;
use App\Policies\ApplicantPolicy;
use App\Policies\AssessmentPolicy;
use App\Policies\AssessmentSchedulePolicy;
use App\Policies\CertificatePolicy;
use App\Policies\MitraPolicy;
use App\Policies\RegistrationPolicy;
use App\Policies\TukPolicy;
use App\Policies\UserPolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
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
        Gate::policy(Registration::class, RegistrationPolicy::class);
        Gate::policy(Assessment::class, AssessmentPolicy::class);
        Gate::policy(AssessmentSchedule::class, AssessmentSchedulePolicy::class);
        Gate::policy(Certificate::class, CertificatePolicy::class);
        Gate::policy(Applicant::class, ApplicantPolicy::class);
    }
}
