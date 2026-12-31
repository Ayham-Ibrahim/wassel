<?php

namespace App\Http\Resources;

use App\Models\Admin;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin Category
 */
class CategoryResource extends JsonResource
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
            'parent_id' => $this->parent_id,
            'name' => $this->name,
            'description' => $this->description,
            'icon_url' => $this->icon_path ? Storage::disk('public')->url($this->icon_path) : null,
            'sort_order' => $this->sort_order,
            'parent' => new CategoryResource($this->whenLoaded('parent')),
            'children' => CategoryResource::collection($this->whenLoaded('children')),
            $this->mergeWhen($request->user() instanceof Admin, fn () => [
                'is_active' => $this->is_active,
                'children_count' => $this->whenCounted('children'),
                'service_types_count' => $this->whenCounted('serviceTypes'),
                'created_at' => $this->created_at?->toIso8601String(),
                'updated_at' => $this->updated_at?->toIso8601String(),
            ]),
        ];
    }
}
