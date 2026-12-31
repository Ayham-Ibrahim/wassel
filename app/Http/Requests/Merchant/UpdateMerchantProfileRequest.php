<?php

namespace App\Http\Requests\Merchant;

use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

/**
 * Create or update the merchant's business profile (SRS §6.2).
 */
class UpdateMerchantProfileRequest extends ApiFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'business_name' => ['required', 'string', 'min:2', 'max:150'],
            'owner_name' => ['nullable', 'string', 'max:150'],
            'business_type' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'city_id' => ['required', 'integer', Rule::exists('cities', 'id')->where('is_active', true)],
            'area_id' => [
                'nullable',
                'integer',
                Rule::exists('areas', 'id')->where('city_id', (int) $this->input('city_id'))->where('is_active', true),
            ],
            'address' => ['nullable', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'regex:'.self::PHONE_REGEX],
            'whatsapp' => ['nullable', 'string', 'regex:'.self::PHONE_REGEX],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'category_ids' => ['required', 'list', 'min:1', 'max:20'],
            'category_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('categories', 'id')->where('is_active', true)->whereNull('deleted_at'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'contact_phone.regex' => 'رقم التواصل غير صالح، يرجى إدخال رقم موبايل سوري صحيح.',
            'whatsapp.regex' => 'رقم الواتساب غير صالح، يرجى إدخال رقم موبايل سوري صحيح.',
            'category_ids.required' => 'يرجى اختيار تصنيف واحد على الأقل لنشاطك.',
            'area_id.exists' => 'المنطقة غير متاحة أو لا تتبع المدينة المختارة.',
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
            'logo' => 'الشعار',
            'category_ids' => 'تصنيفات النشاط',
            'category_ids.*' => 'التصنيف',
        ];
    }
}
