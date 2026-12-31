<?php

namespace App\Http\Requests\Admin\Catalog;

use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

class SaveOfferDurationOptionRequest extends ApiFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'label' => [$this->requiredOnCreate(), 'string', 'max:50'],
            'hours' => [
                $this->requiredOnCreate(),
                'integer',
                'between:1,720',
                Rule::unique('offer_duration_options', 'hours')->ignore($this->route('offer_duration_option')?->id),
            ],
            'is_default' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'between:0,65535'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
