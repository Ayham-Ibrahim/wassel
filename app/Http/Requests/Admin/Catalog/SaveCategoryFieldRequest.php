<?php

namespace App\Http\Requests\Admin\Catalog;

use App\Enums\CategoryFieldType;
use App\Http\Requests\ApiFormRequest;
use App\Models\Category;
use App\Models\CategoryField;
use App\Models\ServiceType;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Create (POST) or update (PATCH) a dynamic request field.
 */
class SaveCategoryFieldRequest extends ApiFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var CategoryField|null $field */
        $field = $this->route('category_field');
        $categoryId = $this->input('category_id', $field?->category_id);
        $type = $this->input('type', $field?->type->value);

        return [
            'category_id' => [
                $this->requiredOnCreate(),
                'integer',
                Rule::exists('categories', 'id')->whereNull('deleted_at'),
            ],
            'service_type_id' => ['nullable', 'integer', Rule::exists('service_types', 'id')],
            'key' => [
                $this->requiredOnCreate(),
                'string',
                'max:50',
                'regex:/^[a-z][a-z0-9_]*$/',
                Rule::unique('category_fields', 'key')->where('category_id', $categoryId)->ignore($field?->id),
            ],
            'label' => [$this->requiredOnCreate(), 'string', 'max:150'],
            'type' => [$this->requiredOnCreate(), Rule::enum(CategoryFieldType::class)],
            'options' => [
                Rule::requiredIf(fn () => CategoryFieldType::tryFrom((string) $type)?->requiresOptions() ?? false),
                'nullable',
                'list',
                'min:1',
                'max:50',
            ],
            'options.*' => ['required', 'string', 'max:100', 'distinct'],
            'validation_rules' => ['nullable', 'array:min,max'],
            'validation_rules.min' => ['nullable', 'numeric'],
            'validation_rules.max' => ['nullable', 'numeric', 'gte:validation_rules.min'],
            'placeholder' => ['nullable', 'string', 'max:255'],
            'help_text' => ['nullable', 'string', 'max:255'],
            'is_required' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'between:0,65535'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'key.regex' => 'المعرّف يجب أن يبدأ بحرف إنجليزي صغير ويحتوي على أحرف صغيرة وأرقام و _ فقط.',
            'options.required' => 'يجب إدخال الخيارات لحقول الاختيار.',
        ];
    }

    /**
     * A field narrowed to a service type must belong to the same branch of the category tree.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['category_id', 'service_type_id'])) {
                    return;
                }

                /** @var CategoryField|null $field */
                $field = $this->route('category_field');
                $serviceTypeId = $this->has('service_type_id') ? $this->input('service_type_id') : $field?->service_type_id;

                if ($serviceTypeId === null) {
                    return;
                }

                $category = Category::find($this->input('category_id', $field?->category_id));
                $serviceType = ServiceType::with('category')->find($serviceTypeId);

                $belongs = $serviceType->category_id === $category->id || $serviceType->category->parent_id === $category->id;

                if (! $belongs) {
                    $validator->errors()->add('service_type_id', 'نوع الخدمة لا يتبع هذا التصنيف.');
                }
            },
        ];
    }
}
