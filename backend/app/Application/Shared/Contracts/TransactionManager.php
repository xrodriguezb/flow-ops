<?php

declare(strict_types=1);

namespace App\Application\Shared\Contracts;

use Closure;

/**
 * Application-level transaction boundary. Handlers wrap the sequence of
 * "update case state, record activity, write outbox message" in a single
 * call so all three commit or roll back together.
 */
interface TransactionManager
{
    /**
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public function run(Closure $callback): mixed;
}
