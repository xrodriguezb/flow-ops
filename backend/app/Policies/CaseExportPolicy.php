<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Users\Enums\UserRole;
use App\Infrastructure\Persistence\Eloquent\CaseExportRecord;
use App\Infrastructure\Persistence\Eloquent\UserRecord;

class CaseExportPolicy
{
    public function view(UserRecord $user, CaseExportRecord $export): bool
    {
        if (in_array($user->role, [UserRole::Admin, UserRole::Manager], true)) {
            return true;
        }

        return $export->requested_by === $user->id;
    }
}
