<?php

declare(strict_types=1);

namespace App\Infrastructure\Providers;

use App\Application\Cases\Contracts\CaseCommentWriter;
use App\Application\Cases\Contracts\CaseEventPublisher;
use App\Application\Cases\Contracts\CaseExportRepository;
use App\Application\Cases\Contracts\CaseQueryService;
use App\Application\Shared\Contracts\IdGenerator;
use App\Application\Shared\Contracts\TransactionManager;
use App\Domain\Cases\Contracts\CaseRepository;
use App\Infrastructure\Messaging\EloquentCaseEventPublisher;
use App\Infrastructure\Persistence\EloquentTransactionManager;
use App\Infrastructure\Persistence\Repositories\EloquentCaseCommentWriter;
use App\Infrastructure\Persistence\Repositories\EloquentCaseExportRepository;
use App\Infrastructure\Persistence\Repositories\EloquentCaseQueryService;
use App\Infrastructure\Persistence\Repositories\EloquentCaseRepository;
use App\Infrastructure\Persistence\StrIdGenerator;
use Illuminate\Support\ServiceProvider;

/**
 * Wires every inward-facing port from Domain and Application to its
 * Infrastructure adapter. Kept in one place so the dependency graph of
 * the hexagonal boundary is easy to point to during a walkthrough.
 */
final class DomainServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CaseRepository::class, EloquentCaseRepository::class);
        $this->app->bind(CaseQueryService::class, EloquentCaseQueryService::class);
        $this->app->bind(CaseEventPublisher::class, EloquentCaseEventPublisher::class);
        $this->app->bind(TransactionManager::class, EloquentTransactionManager::class);
        $this->app->bind(IdGenerator::class, StrIdGenerator::class);
        $this->app->bind(CaseCommentWriter::class, EloquentCaseCommentWriter::class);
        $this->app->bind(CaseExportRepository::class, EloquentCaseExportRepository::class);
    }
}
