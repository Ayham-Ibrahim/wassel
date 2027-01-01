<?php

namespace App\Http\Requests\TopUps;

use App\Http\Requests\ApiFormRequest;

class StoreTopUpRequest extends ApiFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'amount_paid' => ['required', 'numeric', 'min:1', 'max:999999999999', 'decimal:0,2'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...parent::attributes(),
            'amount_paid' => 'المبلغ المدفوع',
            'payment_reference' => 'رقم العملية',
            'notes' => 'الملاحظات',
            'payment_proof' => 'إثبات الدفع',
        ];
    }
}
