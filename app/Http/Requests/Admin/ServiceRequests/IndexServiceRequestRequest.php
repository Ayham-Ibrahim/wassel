<?php

namespace App\Http\Requests\Admin\ServiceRequests;

use App\Enums\ServiceRequestStatus;
use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

class IndexServiceRequestRequest extends ApiFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::enum(ServiceRequestStatus::class)],
            'category_id' => ['nullable', 'integer'],
            'city_id' => ['nullable', 'integer'],
            'area_id' => ['nullable', 'integer'],
            'customer_id' => ['nullable', 'integer'],
            'is_hidden' => ['nullable', 'boolean'],
            'is_urgent' => ['nullable', 'boolean'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
        ];
    }
}
