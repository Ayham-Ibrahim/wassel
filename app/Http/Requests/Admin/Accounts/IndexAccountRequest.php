<?php

namespace App\Http\Requests\Admin\Accounts;

use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

/**
 * Filters shared by the customer and merchant listings; the merchant-only ones are ignored for customers.
 */
class IndexAccountRequest extends ApiFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(UserStatus::class)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'verification_status' => ['nullable', Rule::enum(VerificationStatus::class)],
            'category_id' => ['nullable', 'integer'],
            'city_id' => ['nullable', 'integer'],
            'has_profile' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
        ];
    }
}
