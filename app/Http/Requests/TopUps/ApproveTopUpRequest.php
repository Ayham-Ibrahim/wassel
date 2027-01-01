<?php

namespace App\Http\Requests\TopUps;

use App\Http\Requests\ApiFormRequest;

class ApproveTopUpRequest extends ApiFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'points_credited' => ['required', 'integer', 'between:1,1000000'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [...parent::attributes(), 'points_credited' => 'عدد النقاط المضافة', 'admin_notes' => 'ملاحظات الإدارة'];
    }
}
