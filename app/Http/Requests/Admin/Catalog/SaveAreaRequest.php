<?php

namespace App\Http\Requests\Admin\Catalog;

use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveAreaRequest extends ApiFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $area = $this->route('area');
        $cityId = $this->input('city_id', $area?->city_id);

        return [
            'city_id' => [$this->requiredOnCreate(), 'integer', Rule::exists('cities', 'id')],
            'name' => [
                $this->requiredOnCreate(),
                'string',
                'max:100',
                Rule::unique('areas', 'name')->where('city_id', $cityId)->ignore($area?->id),
            ],
            'sort_order' => ['sometimes', 'integer', 'between:0,65535'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $area = $this->route('area');

                if (! $area || ! $this->has('city_id') || $validator->errors()->has('city_id')) {
                    return;
                }

                if ((int) $this->input('city_id') !== $area->city_id && $area->isInUse()) {
                    $validator->errors()->add('city_id', 'لا يمكن نقل منطقة مرتبطة بطلبات أو تجار إلى مدينة أخرى.');
                }
            },
        ];
    }
}
