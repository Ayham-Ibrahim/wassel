<?php

namespace App\Http\Requests\Merchant;

use App\Http\Requests\ApiFormRequest;

/**
 * Filters for the merchant's list of open requests (SRS §6.5).
 */
class IndexServiceRequestRequest extends ApiFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['nullable', 'integer'],
            'service_type_id' => ['nullable', 'integer'],
            'city_id' => ['nullable', 'integer'],
            'area_id' => ['nullable', 'integer'],
            'is_urgent' => ['nullable', 'boolean'],
            'published_from' => ['nullable', 'date'],
            'my_categories' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:newest,deadline'],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
        ];
    }
}
