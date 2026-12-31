<?php

namespace App\Models;

use App\Models\Concerns\HasActiveAndOrderedScopes;
use Database\Factories\OfferDurationOptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Admin-configurable choices for how long a request stays open for offers.
 */
#[Fillable(['label', 'hours', 'sort_order', 'is_default', 'is_active'])]
class OfferDurationOption extends Model
{
    /** @use HasFactory<OfferDurationOptionFactory> */
    use HasActiveAndOrderedScopes, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hours' => 'integer',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
