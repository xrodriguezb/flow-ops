<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Users\Enums\UserRole;
use App\Infrastructure\Persistence\Eloquent\UserRecord;

class UserPolicy
{
    /**
     * Only a manager or admin needs the user directory, it exists to
     * populate the assignment dropdown.
     */
    public function viewAny(UserRecord $user): bool
    {
        return in_array($user->role, [UserRole::Admin, UserRole::Manager], true);
    }
}
