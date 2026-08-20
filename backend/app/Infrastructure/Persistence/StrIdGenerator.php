<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Shared\Contracts\IdGenerator;
use Illuminate\Support\Str;

final class StrIdGenerator implements IdGenerator
{
    public function uuid(): string
    {
        return (string) Str::uuid();
    }
}
