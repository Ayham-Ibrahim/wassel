<?php

namespace App\Http\Requests\Admin\Catalog;

use App\Http\Requests\ApiFormRequest;
use App\Models\ServiceType;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Create (POST) or update (PATCH) a service type. Service types belong to a subcategory.
 */
class SaveServiceTypeRequest extends ApiFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $serviceType = $this->route('service_type');
        $categoryId = $this->input('category_id', $serviceType?->category_id);

        return [
            'category_id' => [
                $this->requiredOnCreate(),
                'integer',
                Rule::exists('categories', 'id')->whereNotNull('parent_id')->whereNull('deleted_at'),
            ],
            'name' => [
                $this->requiredOnCreate(),
                'string',
                'max:150',
                Rule::unique('service_types', 'name')->where('category_id', $categoryId)->ignore($serviceType?->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['sometimes', 'integer', 'between:0,65535'],
            'is_active' => ['sometimes', 'boolean'],
            'show_price_insights' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'category_id.exists' => 'يجب ربط نوع الخدمة بتصنيف فرعي.',
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var ServiceType|null $serviceType */
                $serviceType = $this->route('service_type');

                if (! $serviceType || ! $this->has('category_id') || $validator->errors()->has('category_id')) {
                    return;
                }

                if ((int) $this->input('category_id') !== $serviceType->category_id && $serviceType->serviceRequests()->withTrashed()->exists()) {
                    $validator->errors()->add('category_id', 'لا يمكن نقل نوع خدمة مرتبط بطلبات سابقة إلى تصنيف آخر.');
                }
            },
        ];
    }
}
