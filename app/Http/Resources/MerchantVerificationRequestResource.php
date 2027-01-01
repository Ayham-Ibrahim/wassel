<?php

namespace App\Http\Resources;

use App\Models\Admin;
use App\Models\MerchantVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MerchantVerificationRequest
 */
class MerchantVerificationRequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isAdmin = $request->user() instanceof Admin;

        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'review_notes' => $this->review_notes,
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'documents' => PrivateAttachmentResource::collection($this->whenLoaded('attachments')),
            'submitted_at' => $this->created_at?->toIso8601String(),
            $this->mergeWhen($isAdmin, fn () => [
                'merchant' => $this->whenLoaded('merchantProfile', fn () => [
                    'profile_id' => $this->merchantProfile->id,
                    'business_name' => $this->merchantProfile->business_name,
                    'verification_status' => $this->merchantProfile->verification_status->value,
                    'user' => $this->merchantProfile->relationLoaded('user') ? [
                        'id' => $this->merchantProfile->user->id,
                        'name' => $this->merchantProfile->user->name,
                        'phone' => $this->merchantProfile->user->phone,
                    ] : null,
                ]),
                'reviewed_by' => $this->whenLoaded('reviewedByAdmin', fn () => $this->reviewedByAdmin ? ['id' => $this->reviewedByAdmin->id, 'name' => $this->reviewedByAdmin->name] : null),
            ]),
        ];
    }
}
