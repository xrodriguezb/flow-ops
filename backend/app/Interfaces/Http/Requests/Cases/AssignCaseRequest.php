<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Requests\Cases;

use App\Infrastructure\Persistence\Eloquent\CaseRecord;
use Illuminate\Foundation\Http\FormRequest;

class AssignCaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var CaseRecord $case */
        $case = $this->route('case');

        return $this->user()->can('assign', $case);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'agent_id' => ['required', 'uuid', 'exists:users,id'],
        ];
    }
}
