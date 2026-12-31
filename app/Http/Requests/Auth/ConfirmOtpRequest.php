<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\ApiFormRequest;

/**
 * Used by both confirm-registration and confirm-login.
 */
class ConfirmOtpRequest extends ApiFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            ...$this->accountTypeRules(),
            ...$this->phoneRules(),
            ...$this->otpCodeRules(),
            ...$this->deviceRules(),
        ];
    }
}
