<?php

namespace App\Http\Resources;

use App\Models\Admin;
use App\Models\Offer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * An offer as each party may see it. Customers see the merchant's public business card but no
 * contact details (those are revealed only after selection, SRS BR-02); the merchant sees their
 * own fee; admins see everything.
 *
 * @mixin Offer
 */
class OfferResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $viewer = $request->user();
        $isAdmin = $viewer instanceof Admin;
        $isOwnerMerchant = $viewer instanceof User && $viewer->id === $this->merchant_id;

        return [
            'id' => $this->id,
            'service_request_id' => $this->service_request_id,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'amount' => $this->amount,
            'currency' => config('munaqasa.currency.code'),
            'execution_days' => $this->execution_days,
            'description' => $this->description,
            'terms' => $this->terms,
            'cycle' => $this->cycle,
            'attachments' => AttachmentResource::collection($this->whenLoaded('attachments')),
            'merchant' => $this->whenLoaded('merchant', fn () => $this->merchantCard($isAdmin)),
            'service_request' => $this->whenLoaded('serviceRequest', fn () => [
                'id' => $this->serviceRequest->id,
                'reference_no' => $this->serviceRequest->reference_no,
                'title' => $this->serviceRequest->title,
                'status' => $this->serviceRequest->status->value,
                'status_label' => $this->serviceRequest->status->label(),
                'cycle' => $this->serviceRequest->cycle,
                'category' => $this->serviceRequest->relationLoaded('category') ? ['id' => $this->serviceRequest->category->id, 'name' => $this->serviceRequest->category->name] : null,
                'city' => $this->serviceRequest->relationLoaded('city') ? ['id' => $this->serviceRequest->city->id, 'name' => $this->serviceRequest->city->name] : null,
                'offers_deadline_at' => $this->serviceRequest->offers_deadline_at?->toIso8601String(),
            ]),
            $this->mergeWhen($isOwnerMerchant || $isAdmin, fn () => [
                'fee_points' => $this->fee_points,
                'withdrawn_at' => $this->withdrawn_at?->toIso8601String(),
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function merchantCard(bool $isAdmin): array
    {
        $profile = $this->merchant->relationLoaded('merchantProfile') ? $this->merchant->merchantProfile : null;

        return [
            'id' => $this->merchant->id,
            'business_name' => $profile?->business_name ?? $this->merchant->name,
            'business_type' => $profile?->business_type,
            'logo_url' => $profile?->logo_path ? Storage::disk('public')->url($profile->logo_path) : null,
            'verification_status' => $profile?->verification_status->value,
            'is_verified' => (bool) $profile?->isVerified(),
            'rating_avg' => (float) ($profile?->rating_avg ?? 0),
            'ratings_count' => (int) ($profile?->ratings_count ?? 0),
            'city' => $profile?->relationLoaded('city') && $profile->city ? ['id' => $profile->city->id, 'name' => $profile->city->name] : null,
            'area' => $profile?->relationLoaded('area') && $profile->area ? ['id' => $profile->area->id, 'name' => $profile->area->name] : null,
            'member_since' => $this->merchant->created_at?->toDateString(),
            ...($isAdmin ? ['name' => $this->merchant->name, 'phone' => $this->merchant->phone] : []),
        ];
    }
}
