<?php

namespace App\Http\Requests\Admin\ServiceRequests;

use App\Http\Requests\ApiFormRequest;

/**
 * A moderation action that must state its reason (hide, cancel).
 */
class ReasonRequest extends ApiFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [...parent::attributes(), 'reason' => 'السبب'];
    }
}
