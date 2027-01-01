<?php

namespace App\Http\Requests\Admin\Wallets;

use App\Http\Requests\ApiFormRequest;

class SaveCategoryFeeRequest extends ApiFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'offer_fee_points' => ['required', 'integer', 'between:0,100000'],
            'selection_fee_points' => ['required', 'integer', 'between:0,100000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...parent::attributes(),
            'offer_fee_points' => 'رسوم تقديم العرض',
            'selection_fee_points' => 'رسوم اختيار العرض',
        ];
    }
}
