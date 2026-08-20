<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Requests\Cases;

use App\Application\Cases\DTOs\CaseFilters;
use App\Domain\Cases\Enums\CasePriority;
use App\Domain\Cases\Enums\CaseSlaState;
use App\Domain\Cases\Enums\CaseStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class SearchCasesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['sometimes', new Enum(CaseStatus::class)],
            'priority' => ['sometimes', new Enum(CasePriority::class)],
            'assignee_id' => ['sometimes', 'uuid'],
            'sla_state' => ['sometimes', new Enum(CaseSlaState::class)],
            'search' => ['sometimes', 'string', 'max:200'],
            'sort' => ['sometimes', 'string', 'max:30'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function toFilters(): CaseFilters
    {
        $data = $this->validated();

        return new CaseFilters(
            status: isset($data['status']) ? CaseStatus::from($data['status']) : null,
            priority: isset($data['priority']) ? CasePriority::from($data['priority']) : null,
            assigneeId: $data['assignee_id'] ?? null,
            slaState: isset($data['sla_state']) ? CaseSlaState::from($data['sla_state']) : null,
            search: $data['search'] ?? null,
            sort: $data['sort'] ?? '-created_at',
            page: (int) ($data['page'] ?? 1),
            perPage: (int) ($data['per_page'] ?? 25),
        );
    }
}
