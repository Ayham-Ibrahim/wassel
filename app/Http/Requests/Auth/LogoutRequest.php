<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\ApiFormRequest;

class LogoutRequest extends ApiFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'fcm_token' => ['nullable', 'string', 'max:255'],
        ];
    }
}
