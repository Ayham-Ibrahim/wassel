<?php

namespace App\Http\Requests;

use App\Enums\AccountType;
use App\Enums\DevicePlatform;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Base form request for the API: shared Arabic messages and Syrian mobile number normalization.
 */
abstract class ApiFormRequest extends FormRequest
{
    /**
     * Syrian mobile numbers in E.164 form, e.g. +963912345678.
     */
    public const PHONE_REGEX = '/^\+9639\d{8}$/';

    /**
     * Normalize the phone number before validation so 0912345678, 963912345678,
     * 00963912345678 and +963 912 345 678 are all stored as +963912345678.
     */
    protected function prepareForValidation(): void
    {
        foreach (['phone', 'contact_phone', 'whatsapp'] as $key) {
            if (is_string($this->input($key)) && $this->input($key) !== '') {
                $this->merge([$key => self::normalizePhone($this->input($key))]);
            }
        }
    }

    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        return match (true) {
            str_starts_with($digits, '00963') => '+'.substr($digits, 2),
            str_starts_with($digits, '963') => '+'.$digits,
            str_starts_with($digits, '09') => '+963'.substr($digits, 1),
            strlen($digits) === 9 && str_starts_with($digits, '9') => '+963'.$digits,
            default => $phone,
        };
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => 'حقل :attribute مطلوب.',
            'required_with' => 'حقل :attribute مطلوب عند إرسال :values.',
            'string' => 'حقل :attribute يجب أن يكون نصاً.',
            'max' => 'حقل :attribute يجب ألا يتجاوز :max.',
            'min' => 'حقل :attribute يجب أن يحتوي على :min رموز على الأقل.',
            'size' => 'حقل :attribute يجب أن يتكون من :size رموز.',
            'digits' => 'حقل :attribute يجب أن يتكون من :digits أرقام.',
            'in' => 'قيمة :attribute غير صحيحة.',
            'email' => 'حقل :attribute يجب أن يكون بريداً إلكترونياً صالحاً.',
            'accepted' => 'يجب الموافقة على :attribute.',
            'image' => 'حقل :attribute يجب أن يكون صورة.',
            'mimes' => 'حقل :attribute يجب أن يكون من نوع: :values.',
            'unique' => 'قيمة :attribute مستخدمة مسبقاً.',
            'exists' => 'قيمة :attribute غير موجودة.',
            'integer' => 'حقل :attribute يجب أن يكون رقماً صحيحاً.',
            'numeric' => 'حقل :attribute يجب أن يكون رقماً.',
            'boolean' => 'حقل :attribute يجب أن يكون صحيحاً أو خاطئاً.',
            'array' => 'حقل :attribute يجب أن يكون مصفوفة.',
            'list' => 'حقل :attribute يجب أن يكون قائمة.',
            'distinct' => 'حقل :attribute يحتوي على قيم مكررة.',
            'regex' => 'صيغة :attribute غير صحيحة.',
            'between' => 'حقل :attribute يجب أن يكون بين :min و :max.',
            'prohibited' => 'لا يمكن إرسال حقل :attribute.',
            'required_if' => 'حقل :attribute مطلوب في هذه الحالة.',
            'phone.regex' => 'رقم الهاتف غير صالح، يرجى إدخال رقم موبايل سوري صحيح.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'account_type' => 'نوع الحساب',
            'phone' => 'رقم الهاتف',
            'name' => 'الاسم',
            'otp_code' => 'كود التحقق',
            'purpose' => 'نوع كود التحقق',
            'accept_terms' => 'شروط الاستخدام وسياسة الخصوصية',
            'fcm_token' => 'رمز الإشعارات',
            'platform' => 'نظام تشغيل الجهاز',
            'avatar' => 'الصورة الشخصية',
            'email' => 'البريد الإلكتروني',
            'password' => 'كلمة المرور',
            'description' => 'الوصف',
            'icon' => 'الأيقونة',
            'sort_order' => 'ترتيب الظهور',
            'is_active' => 'حالة التفعيل',
            'parent_id' => 'التصنيف الرئيسي',
            'category_id' => 'التصنيف',
            'service_type_id' => 'نوع الخدمة',
            'show_price_insights' => 'إظهار المؤشرات السعرية',
            'key' => 'المعرّف',
            'label' => 'العنوان',
            'type' => 'النوع',
            'options' => 'الخيارات',
            'options.*' => 'الخيار',
            'validation_rules' => 'قواعد التحقق',
            'placeholder' => 'النص التوضيحي',
            'help_text' => 'نص المساعدة',
            'is_required' => 'إلزامية الحقل',
            'city_id' => 'المدينة',
            'area_id' => 'المنطقة',
            'hours' => 'عدد الساعات',
            'is_default' => 'الخيار الافتراضي',
            'search' => 'البحث',
            'per_page' => 'عدد العناصر في الصفحة',
        ];
    }

    /**
     * `required` when creating a record, `sometimes` when updating it, so one request class serves both.
     */
    protected function requiredOnCreate(): string
    {
        return $this->isMethod('post') ? 'required' : 'sometimes';
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function phoneRules(): array
    {
        return ['phone' => ['required', 'string', 'regex:'.self::PHONE_REGEX]];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function accountTypeRules(): array
    {
        return ['account_type' => ['required', 'string', Rule::enum(AccountType::class)]];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function deviceRules(): array
    {
        return [
            'fcm_token' => ['nullable', 'string', 'max:255'],
            'platform' => ['nullable', 'required_with:fcm_token', Rule::enum(DevicePlatform::class)],
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function otpCodeRules(): array
    {
        return ['otp_code' => ['required', 'string', 'digits:'.config('munaqasa.otp.length')]];
    }
}
