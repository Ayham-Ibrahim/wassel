<?php

namespace App\Models;

use App\Enums\CategoryFieldType;
use App\Models\Concerns\HasActiveAndOrderedScopes;
use Database\Factories\CategoryFieldFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A dynamic question shown to the customer when creating a request in a category
 * (optionally narrowed to a single service type).
 */
#[Fillable([
    'category_id',
    'service_type_id',
    'key',
    'label',
    'type',
    'options',
    'validation_rules',
    'placeholder',
    'help_text',
    'is_required',
    'sort_order',
    'is_active',
])]
class CategoryField extends Model
{
    /** @use HasFactory<CategoryFieldFactory> */
    use HasActiveAndOrderedScopes, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => CategoryFieldType::class,
            'options' => 'array',
            'validation_rules' => 'array',
            'is_required' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<ServiceType, $this>
     */
    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(ServiceType::class);
    }

    /**
     * Fields that apply to a request in the given subcategory: fields of the subcategory itself
     * and of its main category, either general or specific to the chosen service type.
     */
    #[Scope]
    protected function applicableTo(Builder $query, Category $subcategory, ?int $serviceTypeId = null): void
    {
        $query->whereIn('category_id', array_filter([$subcategory->id, $subcategory->parent_id]))
            ->where(fn (Builder $query) => $query
                ->whereNull('service_type_id')
                ->when($serviceTypeId, fn (Builder $query) => $query->orWhere('service_type_id', $serviceTypeId)));
    }
}
