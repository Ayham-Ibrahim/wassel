<?php

namespace App\Http\Requests\Customer;

use App\Enums\CategoryFieldType;
use App\Http\Requests\ApiFormRequest;
use App\Models\Area;
use App\Models\Category;
use App\Models\CategoryField;
use App\Services\Settings\SettingService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Create and publish a request. The service type must be active and belong to the chosen
 * subcategory (BR-21); dynamic answers are validated against the fields that apply to it.
 */
class StoreServiceRequestRequest extends ApiFormRequest
{
    /** @var Collection<int, CategoryField>|null */
    private ?Collection $applicableFields = null;

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer'],
            'service_type_id' => [
                'required',
                'integer',
                Rule::exists('service_types', 'id')
                    ->where('category_id', (int) $this->input('category_id'))
                    ->where('is_active', true),
            ],
            'city_id' => ['required', 'integer', Rule::exists('cities', 'id')->where('is_active', true)],
            'area_id' => [
                'nullable',
                'integer',
                Rule::exists('areas', 'id')->where('city_id', (int) $this->input('city_id'))->where('is_active', true),
            ],
            'address_details' => ['nullable', 'string', 'max:500'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'description' => ['required', 'string', 'min:3', 'max:5000'],
            'is_urgent' => ['sometimes', 'boolean'],
            'offer_duration_option_id' => [
                'required',
                'integer',
                Rule::exists('offer_duration_options', 'id')->where('is_active', true),
            ],
            'images' => ['nullable', 'list', 'max:'.$this->maxImages()],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            ...$this->answerRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'service_type_id.exists' => 'نوع الخدمة غير متاح أو لا يتبع التصنيف المختار.',
            'area_id.exists' => 'المنطقة غير متاحة أو لا تتبع المدينة المختارة.',
            'images.max' => 'لا يمكن رفع أكثر من :max صور.',
            'images.*.max' => 'حجم الصورة يجب ألا يتجاوز 5 ميغابايت.',
            'answers.array' => 'الإجابات تحتوي على حقول غير معروفة.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...parent::attributes(),
            'address_details' => 'الموقع التفصيلي',
            'latitude' => 'خط العرض',
            'longitude' => 'خط الطول',
            'title' => 'عنوان الطلب',
            'description' => 'وصف الطلب',
            'is_urgent' => 'الاستعجال',
            'offer_duration_option_id' => 'مدة استقبال العروض',
            'images' => 'الصور',
            'images.*' => 'الصورة',
            ...$this->applicableFields()->mapWithKeys(fn (CategoryField $field) => ["answers.{$field->key}" => $field->label])->all(),
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $validator->errors()->has('category_id') && ! $this->subcategory()) {
                    $validator->errors()->add('category_id', 'التصنيف المختار غير متاح، يرجى اختيار تصنيف فرعي فعّال.');
                }

                if ($validator->errors()->hasAny(['city_id', 'area_id']) || $this->filled('area_id')) {
                    return;
                }

                $cityHasAreas = Area::where('city_id', $this->integer('city_id'))->active()->exists();

                if ($cityHasAreas) {
                    $validator->errors()->add('area_id', 'يرجى اختيار المنطقة.');
                }
            },
        ];
    }

    private function subcategory(): ?Category
    {
        return Category::sub()->available()->find($this->integer('category_id'));
    }

    /**
     * @return Collection<int, CategoryField>
     */
    private function applicableFields(): Collection
    {
        if ($this->applicableFields !== null) {
            return $this->applicableFields;
        }

        $subcategory = $this->subcategory();

        return $this->applicableFields = $subcategory
            ? CategoryField::active()->applicableTo($subcategory, $this->integer('service_type_id') ?: null)->ordered()->get()
            : new Collection;
    }

    /**
     * Build validation rules for `answers.*` from the admin-defined fields.
     *
     * @return array<string, array<int, mixed>>
     */
    private function answerRules(): array
    {
        $fields = $this->applicableFields();

        $rules = [
            'answers' => $fields->isEmpty()
                ? ['nullable', 'array', 'max:0']
                : ['nullable', 'array:'.$fields->pluck('key')->implode(',')],
        ];

        foreach ($fields as $field) {
            $presence = $field->is_required ? 'required' : 'nullable';
            $min = $field->validation_rules['min'] ?? null;
            $max = $field->validation_rules['max'] ?? null;
            $key = "answers.{$field->key}";

            $rules[$key] = match ($field->type) {
                CategoryFieldType::Text => [$presence, 'string', 'max:'.($max ?? 255), ...($min !== null ? ['min:'.$min] : [])],
                CategoryFieldType::Textarea => [$presence, 'string', 'max:'.($max ?? 2000), ...($min !== null ? ['min:'.$min] : [])],
                CategoryFieldType::Number => [$presence, 'numeric', ...($min !== null ? ['min:'.$min] : []), ...($max !== null ? ['max:'.$max] : [])],
                CategoryFieldType::Select => [$presence, 'string', Rule::in($field->options ?? [])],
                CategoryFieldType::MultiSelect => [$presence, 'list'],
                CategoryFieldType::Checkbox => [$field->is_required ? 'accepted' : 'nullable', 'boolean'],
                CategoryFieldType::Date => [$presence, 'date'],
            };

            if ($field->type === CategoryFieldType::MultiSelect) {
                $rules["{$key}.*"] = ['string', 'distinct', Rule::in($field->options ?? [])];
            }
        }

        return $rules;
    }

    private function maxImages(): int
    {
        return (int) app(SettingService::class)->get('requests.max_attachments', 5);
    }
}
