<?php

declare(strict_types=1);

namespace App\Application\Shared\Contracts;

interface IdGenerator
{
    public function uuid(): string;
}
