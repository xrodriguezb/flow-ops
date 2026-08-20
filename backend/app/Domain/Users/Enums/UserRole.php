<?php

declare(strict_types=1);

namespace App\Domain\Users\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Manager = 'manager';
    case Agent = 'agent';
}
