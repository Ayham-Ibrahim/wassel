<?php

namespace App\Http\Resources;

use App\Models\Admin;
use App\Models\City;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin City
 */
class CityResource extends JsonResource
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
            'name' => $this->name,
            'sort_order' => $this->sort_order,
            'areas' => AreaResource::collection($this->whenLoaded('areas')),
            $this->mergeWhen($request->user() instanceof Admin, fn () => [
                'is_active' => $this->is_active,
                'areas_count' => $this->whenCounted('areas'),
                'created_at' => $this->created_at?->toIso8601String(),
                'updated_at' => $this->updated_at?->toIso8601String(),
            ]),
        ];
    }
}
