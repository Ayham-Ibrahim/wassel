<?php

namespace App\Http\Requests\Admin\Catalog;

use App\Http\Requests\ApiFormRequest;

/**
 * Shared filters for the admin catalog listings.
 */
class IndexCatalogRequest extends ApiFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
            'level' => ['nullable', 'in:main,sub'],
            'parent_id' => ['nullable', 'integer'],
            'category_id' => ['nullable', 'integer'],
            'city_id' => ['nullable', 'integer'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
        ];
    }

    public function perPage(): int
    {
        return $this->integer('per_page', 25);
    }
}
