<?php

namespace App\Http\Requests\Customer;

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
            'status' => ['nullable', Rule::enum(ServiceRequestStatus::class)],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
        ];
    }
}
