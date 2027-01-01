<?php

namespace App\Models;

use App\Models\Concerns\HasActiveAndOrderedScopes;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Two-level category tree: a main category has `parent_id = null`, a subcategory points to its main category.
 */
#[Fillable(['parent_id', 'name', 'description', 'icon_path', 'sort_order', 'is_active'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasActiveAndOrderedScopes, HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    /**
     * @return HasMany<Category, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    /**
     * @return HasMany<ServiceType, $this>
     */
    public function serviceTypes(): HasMany
    {
        return $this->hasMany(ServiceType::class);
    }

    /**
     * @return HasMany<CategoryField, $this>
     */
    public function fields(): HasMany
    {
        return $this->hasMany(CategoryField::class);
    }

    /**
     * @return BelongsToMany<MerchantProfile, $this>
     */
    public function merchantProfiles(): BelongsToMany
    {
        return $this->belongsToMany(MerchantProfile::class, 'merchant_category');
    }

    /**
     * Requests filed under this category, whether it is their subcategory or their main category.
     *
     * @return HasMany<ServiceRequest, $this>
     */
    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class);
    }

    /**
     * @return HasMany<ServiceRequest, $this>
     */
    public function mainCategoryServiceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class, 'main_category_id');
    }

    /**
     * Whether other records depend on this category, so it may only be deactivated, not deleted.
     */
    /**
     * @return HasOne<CategoryFee, $this>
     */
    public function fee(): HasOne
    {
        return $this->hasOne(CategoryFee::class);
    }

    public function isInUse(): bool
    {
        return $this->children()->exists()
            || $this->serviceTypes()->exists()
            || $this->fields()->exists()
            || $this->merchantProfiles()->exists()
            || $this->serviceRequests()->withTrashed()->exists()
            || $this->mainCategoryServiceRequests()->withTrashed()->exists();
    }

    public function isMain(): bool
    {
        return $this->parent_id === null;
    }

    /**
     * Categories the apps may show: active, and (for a subcategory) under an active main category.
     */
    #[Scope]
    protected function available(Builder $query): void
    {
        $query->where($query->qualifyColumn('is_active'), true)
            ->where(fn (Builder $query) => $query
                ->whereNull($query->qualifyColumn('parent_id'))
                ->orWhereHas('parent', fn (Builder $parent) => $parent->where('is_active', true)));
    }

    #[Scope]
    protected function main(Builder $query): void
    {
        $query->whereNull('parent_id');
    }

    #[Scope]
    protected function sub(Builder $query): void
    {
        $query->whereNotNull('parent_id');
    }
}
