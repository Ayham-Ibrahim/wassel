<?php

namespace App\Http\Requests\Offers;

class UpdateOfferRequest extends StoreOfferRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'amount' => ['sometimes', 'numeric', 'min:1', 'max:999999999999', 'decimal:0,2'],
            'execution_days' => ['sometimes', 'integer', 'between:0,365'],
            'description' => ['sometimes', 'string', 'min:10', 'max:3000'],
            'terms' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }
}
