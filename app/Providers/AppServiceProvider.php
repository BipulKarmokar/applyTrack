<?php

namespace App\Providers;

use App\Models\ApplicationAttachment;
use App\Models\ApplicationTask;
use App\Models\JobApplication;
use App\Policies\ApplicationAttachmentPolicy;
use App\Policies\ApplicationTaskPolicy;
use App\Policies\JobApplicationPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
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
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Gate::policy(JobApplication::class, JobApplicationPolicy::class);
        Gate::policy(ApplicationTask::class, ApplicationTaskPolicy::class);
        Gate::policy(ApplicationAttachment::class, ApplicationAttachmentPolicy::class);
    }
}
