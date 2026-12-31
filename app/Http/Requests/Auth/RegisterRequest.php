<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\ApiFormRequest;

class RegisterRequest extends ApiFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            ...$this->accountTypeRules(),
            ...$this->phoneRules(),
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'accept_terms' => ['accepted'],
        ];
    }
}
