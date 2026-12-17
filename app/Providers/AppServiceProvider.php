<?php

namespace App\Providers;

use App\Models\BirthdaySetting;
use App\Models\PersonalisedLearning\Course;
use App\Models\PersonalisedLearning\LearningPlan;
use App\Models\PersonalisedLearning\LearningRequest;
use App\Models\PersonalisedLearning\LearningSession;
use App\Models\PersonalisedLearning\Programme;
use App\Models\PersonalisedLearning\TutorProfile;
use App\Models\StudentRecord;
use App\Models\User;
use App\Policies\PersonalisedLearning\CoursePolicy;
use App\Policies\PersonalisedLearning\LearningPlanPolicy;
use App\Policies\PersonalisedLearning\LearningRequestPolicy;
use App\Policies\PersonalisedLearning\LearningSessionPolicy;
use App\Policies\PersonalisedLearning\ProgrammePolicy;
use App\Policies\PersonalisedLearning\TutorProfilePolicy;
use App\Services\BirthdayService;
use App\Services\ClassPilot\Contracts\AiProvider;
use App\Services\ClassPilot\GeminiProvider;
use App\Services\ClassPilot\GroqProvider;
use App\Services\ClassPilot\OpenRouterProvider;
use App\Services\ClassPilot\ResilientAiProvider;
use App\Support\SiteSettings;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        Schema::defaultStringLength(100);
        $this->app->bind(AiProvider::class, function ($app) {
            return new ResilientAiProvider([
                'gemini' => $app->make(GeminiProvider::class),
                'groq' => $app->make(GroqProvider::class),
                'openrouter' => $app->make(OpenRouterProvider::class),
            ]);
        });
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Gate::policy(Programme::class, ProgrammePolicy::class);
        Gate::policy(Course::class, CoursePolicy::class);
        Gate::policy(LearningRequest::class, LearningRequestPolicy::class);
        Gate::policy(LearningPlan::class, LearningPlanPolicy::class);
        Gate::policy(LearningSession::class, LearningSessionPolicy::class);
        Gate::policy(TutorProfile::class, TutorProfilePolicy::class);

        User::saved(function (User $user): void {
            if ($user->wasRecentlyCreated || $user->wasChanged(['birthday', 'birthday_is_private', 'school_id', 'locked', 'deleted_at', 'name', 'profile_photo_path'])) {
                if ($user->school_id) {
                    app(BirthdayService::class)->clearCache((int) $user->school_id);
                }
            }
        });
        User::deleted(function (User $user): void {
            if ($user->school_id) {
                app(BirthdayService::class)->clearCache((int) $user->school_id);
            }
        });
        BirthdaySetting::saved(fn (BirthdaySetting $settings) => app(BirthdayService::class)->clearCache((int) $settings->school_id));
        StudentRecord::saved(function (StudentRecord $record): void {
            $schoolId = $record->user()->value('school_id');
            if ($schoolId) {
                app(BirthdayService::class)->clearCache((int) $schoolId);
            }
        });

        Validator::extend('complex_password', function ($attribute, $value, $parameters, $validator) {
            return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $value);
        });

        Validator::replacer('complex_password', function ($message, $attribute, $rule, $parameters) {
            return str_replace(':attribute', $attribute, 'The :attribute must be at least 8 characters long and include at least one uppercase letter, one lowercase letter, one number, and one special character.');
        });

        Validator::extend('password_confirmation', function ($attribute, $value, $parameters, $validator) {
            return $value === $validator->getData()[$parameters[0]];
        });

        // Implicitly grant super admin role all permission checks using can()
        Gate::after(function ($user, $ability) {
            if ($user->hasAnyRole(['super-admin', 'super_admin'])) {
                return true;
            }
        });

        View::composer(['layouts.app', 'partials.header', 'partials.footer', 'livewire.site.*', 'livewire.recognitions.public-recognitions', 'pages.face-of-the-week', 'pages.open-learning', 'livewire.open-learning.*', 'auth.login', 'auth.register', 'auth.forgot-password', 'auth.reset-password'], function ($view): void {
            $school = SiteSettings::resolveSchool();
            $isPublic = request()->routeIs('home', 'about', 'academics', 'open-learning', 'face-of-the-week', 'why-elites', 'admission', 'prospectus', 'gallery', 'team', 'team.show', 'contact', 'login', 'register', 'password.request', 'password.email', 'password.reset', 'password.update');
            $settings = $isPublic ? SiteSettings::forPublicSite() : SiteSettings::forSchool($school?->id);

            $view->with('publicSiteSchool', $school)
                ->with('publicSiteSettings', $settings);
        });
    }
}
