<?php

namespace App\Http\Requests\Verification;

use App\Http\Requests\ApiFormRequest;

/**
 * Optional notes when approving a verification request.
 */
class ReviewNotesRequest extends ApiFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [...parent::attributes(), 'notes' => 'الملاحظات'];
    }
}
