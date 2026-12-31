<?php

namespace App\Http\Resources;

use App\Models\MerchantProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin MerchantProfile
 */
class MerchantProfileResource extends JsonResource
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
            'business_name' => $this->business_name,
            'owner_name' => $this->owner_name,
            'business_type' => $this->business_type,
            'description' => $this->description,
            'city' => $this->whenLoaded('city', fn () => $this->city ? ['id' => $this->city->id, 'name' => $this->city->name] : null),
            'area' => $this->whenLoaded('area', fn () => $this->area ? ['id' => $this->area->id, 'name' => $this->area->name] : null),
            'address' => $this->address,
            'contact_phone' => $this->contact_phone,
            'whatsapp' => $this->whatsapp,
            'logo_url' => $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null,
            'verification_status' => $this->verification_status->value,
            'verification_status_label' => $this->verification_status->label(),
            'verified_at' => $this->verified_at?->toIso8601String(),
            'rating_avg' => (float) $this->rating_avg,
            'ratings_count' => $this->ratings_count,
            'categories' => CategoryResource::collection($this->whenLoaded('categories')),
        ];
    }
}
