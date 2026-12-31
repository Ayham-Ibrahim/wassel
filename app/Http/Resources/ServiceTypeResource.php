<?php

namespace App\Http\Resources;

use App\Models\Admin;
use App\Models\ServiceType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ServiceType
 */
class ServiceTypeResource extends JsonResource
{
    /**
     * The price-insights flag is internal (BR-26) and only shown to admins.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'name' => $this->name,
            'description' => $this->description,
            'sort_order' => $this->sort_order,
            'category' => new CategoryResource($this->whenLoaded('category')),
            $this->mergeWhen($request->user() instanceof Admin, fn () => [
                'is_active' => $this->is_active,
                'show_price_insights' => $this->show_price_insights,
                'created_at' => $this->created_at?->toIso8601String(),
                'updated_at' => $this->updated_at?->toIso8601String(),
            ]),
        ];
    }
}
