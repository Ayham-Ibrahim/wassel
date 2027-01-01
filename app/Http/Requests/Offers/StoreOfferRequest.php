<?php

namespace App\Http\Requests\Offers;

use App\Http\Requests\ApiFormRequest;

class StoreOfferRequest extends ApiFormRequest
{
    public const MAX_ATTACHMENTS = 5;

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:1', 'max:999999999999', 'decimal:0,2'],
            'execution_days' => ['required', 'integer', 'between:0,365'],
            'description' => ['required', 'string', 'min:10', 'max:3000'],
            'terms' => ['nullable', 'string', 'max:2000'],
            'attachments' => ['nullable', 'list', 'max:'.self::MAX_ATTACHMENTS],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...parent::attributes(),
            'amount' => 'قيمة العرض',
            'execution_days' => 'مدة التنفيذ بالأيام',
            'description' => 'وصف العرض',
            'terms' => 'الشروط والملاحظات',
            'attachments' => 'مرفقات العرض',
            'attachments.*' => 'المرفق',
        ];
    }
}
