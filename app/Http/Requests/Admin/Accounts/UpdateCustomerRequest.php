<?php

namespace App\Http\Requests\Admin\Accounts;

use App\Http\Requests\ApiFormRequest;

/**
 * Data an admin may correct on a customer account. The phone number is the login identity and is not editable.
 */
class UpdateCustomerRequest extends ApiFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
        ];
    }
}
