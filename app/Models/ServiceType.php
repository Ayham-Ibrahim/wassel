<?php

namespace App\Models;

use App\Models\Concerns\HasActiveAndOrderedScopes;
use Database\Factories\ServiceTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A concrete service under a subcategory (e.g. "تركيب سخان").
 */
#[Fillable(['category_id', 'name', 'description', 'sort_order', 'is_active', 'show_price_insights'])]
class ServiceType extends Model
{
    /** @use HasFactory<ServiceTypeFactory> */
    use HasActiveAndOrderedScopes, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'show_price_insights' => 'boolean',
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
     * @return HasMany<ServiceRequest, $this>
     */
    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class);
    }

    /**
     * Dynamic fields shown only for this service type.
     *
     * @return HasMany<CategoryField, $this>
     */
    public function fields(): HasMany
    {
        return $this->hasMany(CategoryField::class);
    }

    /**
     * Service types a customer may choose: active, under an available subcategory.
     */
    #[Scope]
    protected function available(Builder $query): void
    {
        $query->where($query->qualifyColumn('is_active'), true)
            ->whereHas('category', fn (Builder $category) => $category->available());
    }

    /**
     * Requests keep pointing at their service type, so a used type may only be deactivated.
     */
    public function isInUse(): bool
    {
        return $this->serviceRequests()->withTrashed()->exists() || $this->fields()->exists();
    }
}
