<?php

namespace App\Http\Resources;

use App\Models\Admin;
use App\Models\Area;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Area
 */
class AreaResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'city_id' => $this->city_id,
            'name' => $this->name,
            'sort_order' => $this->sort_order,
            'city' => new CityResource($this->whenLoaded('city')),
            $this->mergeWhen($request->user() instanceof Admin, fn () => [
                'is_active' => $this->is_active,
                'created_at' => $this->created_at?->toIso8601String(),
                'updated_at' => $this->updated_at?->toIso8601String(),
            ]),
        ];
    }
}
