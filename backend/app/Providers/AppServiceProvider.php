<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Users\Enums\UserRole;
use App\Infrastructure\Persistence\Eloquent\CaseExportRecord;
use App\Infrastructure\Persistence\Eloquent\CaseRecord;
use App\Infrastructure\Persistence\Eloquent\UserRecord;
use App\Policies\CaseExportPolicy;
use App\Policies\CasePolicy;
use App\Policies\UserPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        RateLimiter::for('login', function ($request) {
            return Limit::perMinute(5)->by(mb_strtolower((string) $request->input('email')).'|'.$request->ip());
        });

        RateLimiter::for('exports', function ($request) {
            return Limit::perHour(10)->by($request->user()->id);
        });

        Gate::policy(CaseRecord::class, CasePolicy::class);
        Gate::policy(CaseExportRecord::class, CaseExportPolicy::class);
        Gate::policy(UserRecord::class, UserPolicy::class);

        Gate::define('exportCases', function (UserRecord $user) {
            return in_array($user->role, [UserRole::Admin, UserRole::Manager], true);
        });
    }
}
