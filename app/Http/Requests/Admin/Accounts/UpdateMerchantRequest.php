<?php

namespace App\Http\Requests\Admin\Accounts;

use App\Http\Requests\ApiFormRequest;
use App\Models\User;
use Illuminate\Validation\Rule;

/**
 * Data an admin may correct on a merchant account and its business profile.
 * Verification status changes through the verification workflow (M2), not here.
 */
class UpdateMerchantRequest extends ApiFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'min:2', 'max:100'],
            'business_name' => ['sometimes', 'string', 'min:2', 'max:150'],
            'owner_name' => ['sometimes', 'nullable', 'string', 'max:150'],
            'business_type' => ['sometimes', 'nullable', 'string', 'max:100'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'city_id' => ['sometimes', 'integer', Rule::exists('cities', 'id')],
            'area_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('areas', 'id')->where('city_id', (int) $this->input('city_id', $this->merchantCityId())),
            ],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'contact_phone' => ['sometimes', 'nullable', 'string', 'regex:'.self::PHONE_REGEX],
            'whatsapp' => ['sometimes', 'nullable', 'string', 'regex:'.self::PHONE_REGEX],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...parent::attributes(),
            'business_name' => 'الاسم التجاري',
            'owner_name' => 'اسم صاحب الحساب',
            'business_type' => 'نوع النشاط',
            'address' => 'العنوان',
            'contact_phone' => 'رقم التواصل',
            'whatsapp' => 'رقم الواتساب',
        ];
    }

    private function merchantCityId(): ?int
    {
        return User::merchants()->find($this->route('merchant'))?->merchantProfile?->city_id;
    }
}
