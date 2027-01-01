<?php

namespace App\Http\Resources;

use App\Models\Admin;
use App\Models\RequestAnswer;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Fees\CategoryFeeResolver;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One resource for the three audiences:
 * - the owning customer sees everything about their request;
 * - a merchant sees the request but not the customer or the detailed address (BR-02, SRS §4.8);
 * - an admin additionally sees the customer and moderation data.
 *
 * @mixin ServiceRequest
 */
class ServiceRequestResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $viewer = $request->user();
        $isAdmin = $viewer instanceof Admin;
        $isOwner = $viewer instanceof User && $viewer->id === $this->customer_id;
        $isMerchant = $viewer instanceof User && $viewer->isMerchant();
        $canSeeExactLocation = $isAdmin || $isOwner;

        return [
            'id' => $this->id,
            'reference_no' => $this->reference_no,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'is_urgent' => $this->is_urgent,
            'main_category' => $this->whenLoaded('mainCategory', fn () => ['id' => $this->mainCategory->id, 'name' => $this->mainCategory->name]),
            'category' => $this->whenLoaded('category', fn () => ['id' => $this->category->id, 'name' => $this->category->name]),
            'service_type' => $this->whenLoaded('serviceType', fn () => ['id' => $this->serviceType->id, 'name' => $this->serviceType->name]),
            'city' => $this->whenLoaded('city', fn () => ['id' => $this->city->id, 'name' => $this->city->name]),
            'area' => $this->whenLoaded('area', fn () => $this->area ? ['id' => $this->area->id, 'name' => $this->area->name] : null),
            $this->mergeWhen($canSeeExactLocation, fn () => [
                'address_details' => $this->address_details,
                'latitude' => $this->latitude,
                'longitude' => $this->longitude,
            ]),
            'offer_duration_hours' => $this->offer_duration_hours,
            'offers_count' => $this->offers_count,
            'published_at' => $this->published_at?->toIso8601String(),
            'offers_deadline_at' => $this->offers_deadline_at?->toIso8601String(),
            'remaining_seconds' => $this->status->isAcceptingOffers() && $this->offers_deadline_at
                ? max(0, (int) now()->diffInSeconds($this->offers_deadline_at, false))
                : 0,
            'images' => AttachmentResource::collection($this->whenLoaded('attachments')),
            'answers' => $this->whenLoaded('answers', fn () => $this->answers->map(fn (RequestAnswer $answer) => [
                'key' => $answer->field_key_snapshot,
                'label' => $answer->field_label_snapshot,
                'value' => $answer->value,
            ])),
            'created_at' => $this->created_at?->toIso8601String(),
            $this->mergeWhen($isMerchant, fn () => [
                'offer_fee_points' => $this->relationLoaded('category') ? app(CategoryFeeResolver::class)->offerFeeFor($this->category) : null,
                'my_offer' => $this->whenLoaded('offers', function () {
                    $offer = $this->offers->firstWhere('cycle', $this->cycle);

                    return $offer ? ['id' => $offer->id, 'status' => $offer->status->value, 'amount' => $offer->amount] : null;
                }),
            ]),
            $this->mergeWhen($isAdmin, fn () => [
                'customer' => new UserResource($this->whenLoaded('customer')),
                'is_hidden' => $this->is_hidden,
                'hidden_reason' => $this->hidden_reason,
                'cycle' => $this->cycle,
                'cancelled_at' => $this->cancelled_at?->toIso8601String(),
                'cancellation_reason' => $this->cancellation_reason,
                'status_histories' => RequestStatusHistoryResource::collection($this->whenLoaded('statusHistories')),
            ]),
        ];
    }
}
