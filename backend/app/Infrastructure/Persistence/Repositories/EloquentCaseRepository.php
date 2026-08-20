<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Cases\Contracts\CaseRepository;
use App\Domain\Cases\Entities\OperationalCase;
use App\Domain\Cases\Exceptions\CaseNotFound;
use App\Domain\Cases\ValueObjects\CaseId;
use App\Infrastructure\Persistence\Eloquent\CaseRecord;
use App\Infrastructure\Persistence\Mappers\CaseMapper;

final class EloquentCaseRepository implements CaseRepository
{
    public function __construct(private readonly CaseMapper $mapper) {}

    public function get(CaseId $id): OperationalCase
    {
        $record = CaseRecord::find($id->toString());

        if ($record === null) {
            throw CaseNotFound::withId($id);
        }

        return $this->mapper->toDomain($record);
    }

    public function save(OperationalCase $case): void
    {
        CaseRecord::query()->updateOrCreate(
            ['id' => $case->id()->toString()],
            $this->mapper->toAttributes($case),
        );
    }
}
