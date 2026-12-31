<?php

namespace App\Http\Requests\Admin\Catalog;

use App\Http\Requests\ApiFormRequest;
use App\Models\Category;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Create (POST) or update (PATCH) a category. Categories are two levels deep:
 * a main category, or a subcategory whose parent is a main category.
 */
class SaveCategoryRequest extends ApiFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $category = $this->route('category');
        $parentId = $this->has('parent_id') ? $this->input('parent_id') : $category?->parent_id;

        return [
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->whereNull('parent_id')->whereNull('deleted_at'),
            ],
            'name' => [
                $this->requiredOnCreate(),
                'string',
                'max:100',
                Rule::unique('categories', 'name')
                    ->where(fn ($query) => $parentId ? $query->where('parent_id', $parentId) : $query->whereNull('parent_id'))
                    ->whereNull('deleted_at')
                    ->ignore($category?->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'icon' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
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
                /** @var Category|null $category */
                $category = $this->route('category');

                if (! $category || ! $this->has('parent_id') || $validator->errors()->has('parent_id')) {
                    return;
                }

                $newParentId = $this->input('parent_id') === null ? null : (int) $this->input('parent_id');

                if ($newParentId === $category->parent_id) {
                    return;
                }

                if ($newParentId === $category->id) {
                    $validator->errors()->add('parent_id', 'لا يمكن أن يكون التصنيف تابعاً لنفسه.');
                } elseif ($newParentId !== null && $category->children()->exists()) {
                    $validator->errors()->add('parent_id', 'لا يمكن تحويل تصنيف رئيسي لديه تصنيفات فرعية إلى تصنيف فرعي.');
                } elseif ($category->serviceRequests()->withTrashed()->exists() || $category->mainCategoryServiceRequests()->withTrashed()->exists()) {
                    $validator->errors()->add('parent_id', 'لا يمكن نقل تصنيف مرتبط بطلبات سابقة.');
                }
            },
        ];
    }
}
