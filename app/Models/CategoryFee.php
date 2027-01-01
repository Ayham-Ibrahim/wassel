<?php

namespace App\Models;

use Database\Factories\CategoryFeeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Points charged to merchants for offers in a category: the offer fee when submitting
 * and the selection fee when the customer selects the offer (decision v1.2: merchant pays).
 */
#[Fillable(['category_id', 'offer_fee_points', 'selection_fee_points', 'is_active', 'updated_by_admin_id'])]
class CategoryFee extends Model
{
    /** @use HasFactory<CategoryFeeFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'offer_fee_points' => 'integer',
            'selection_fee_points' => 'integer',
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
     * @return BelongsTo<Admin, $this>
     */
    public function updatedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'updated_by_admin_id');
    }
}
