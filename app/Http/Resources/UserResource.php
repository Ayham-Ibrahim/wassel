<?php

namespace App\Http\Resources;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin User
 */
class UserResource extends JsonResource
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
            'account_type' => $this->account_type->value,
            'name' => $this->name,
            'phone' => $this->phone,
            'is_phone_verified' => $this->phone_verified_at !== null,
            'status' => $this->status->value,
            'avatar_url' => $this->avatar_path ? Storage::disk('public')->url($this->avatar_path) : null,
            'terms_accepted_at' => $this->terms_accepted_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            $this->mergeWhen($request->user() instanceof Admin, fn () => [
                'suspended_at' => $this->suspended_at?->toIso8601String(),
                'suspension_reason' => $this->suspension_reason,
                'last_login_at' => $this->last_login_at?->toIso8601String(),
                'service_requests_count' => $this->whenCounted('serviceRequests'),
                'merchant_profile' => new MerchantProfileResource($this->whenLoaded('merchantProfile')),
            ]),
        ];
    }
}
