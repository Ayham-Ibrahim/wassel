<?php

namespace App\Http\Requests\Admin\Wallets;

use App\Http\Requests\ApiFormRequest;

class WalletAdjustmentRequest extends ApiFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'direction' => ['required', 'string', 'in:credit,debit'],
            'points' => ['required', 'integer', 'between:1,1000000'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [...parent::attributes(), 'direction' => 'نوع الحركة', 'points' => 'عدد النقاط', 'reason' => 'السبب'];
    }
}
