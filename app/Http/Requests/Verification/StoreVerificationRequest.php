<?php

namespace App\Http\Requests\Verification;

use App\Http\Requests\ApiFormRequest;

class StoreVerificationRequest extends ApiFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'commercial_register' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'identity_documents' => ['required', 'list', 'min:1', 'max:2'],
            'identity_documents.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...parent::attributes(),
            'commercial_register' => 'السجل التجاري',
            'identity_documents' => 'الهوية الشخصية',
            'identity_documents.*' => 'صورة الهوية',
        ];
    }
}
