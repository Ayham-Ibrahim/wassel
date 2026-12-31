<?php

namespace App\Http\Requests\Auth;

use App\Enums\OtpPurpose;
use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

class ResendOtpRequest extends ApiFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            ...$this->accountTypeRules(),
            ...$this->phoneRules(),
            'purpose' => ['required', 'string', Rule::enum(OtpPurpose::class)],
        ];
    }
}
