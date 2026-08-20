<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Users\Enums\UserRole;
use App\Infrastructure\Persistence\Eloquent\UserRecord;
use Illuminate\Support\Facades\Gate;
use Laravel\Horizon\HorizonApplicationServiceProvider;

class HorizonServiceProvider extends HorizonApplicationServiceProvider
{
    public function boot(): void
    {
        parent::boot();
    }

    /**
     * Horizon is open to anyone in local (see HorizonApplicationServiceProvider::authorize).
     * In every other environment only an authenticated admin may view it.
     */
    protected function gate(): void
    {
        Gate::define('viewHorizon', function (?UserRecord $user) {
            return $user?->role === UserRole::Admin;
        });
    }
}
