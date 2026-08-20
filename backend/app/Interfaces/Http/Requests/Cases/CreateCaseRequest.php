<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Requests\Cases;

use App\Domain\Cases\Enums\CasePriority;
use App\Infrastructure\Persistence\Eloquent\CaseRecord;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class CreateCaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', CaseRecord::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:5000'],
            'priority' => ['required', new Enum(CasePriority::class)],
        ];
    }
}
