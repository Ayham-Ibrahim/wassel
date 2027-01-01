<?php

namespace App\Http\Requests\Offers;

use App\Enums\OfferStatus;
use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

/**
 * Offer list filters. The customer list uses sort; the merchant and admin lists use the filters.
 */
class IndexOfferRequest extends ApiFormRequest
{
    public const SORTS = ['lowest_price', 'highest_price', 'fastest', 'newest', 'top_rated'];

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(OfferStatus::class)],
            'sort' => ['nullable', Rule::in(self::SORTS)],
            'service_request_id' => ['nullable', 'integer'],
            'merchant_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
        ];
    }
}
