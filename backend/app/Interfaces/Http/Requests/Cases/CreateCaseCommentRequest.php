<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Requests\Cases;

use App\Infrastructure\Persistence\Eloquent\CaseRecord;
use Illuminate\Foundation\Http\FormRequest;

class CreateCaseCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var CaseRecord $case */
        $case = $this->route('case');

        return $this->user()->can('comment', $case);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:2000'],
        ];
    }
}
