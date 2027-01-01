<?php

namespace App\Http\Resources;

use App\Models\Admin;
use App\Models\TopUpRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TopUpRequest
 */
class TopUpRequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isAdmin = $request->user() instanceof Admin;

        return [
            'id' => $this->id,
            'reference_no' => $this->reference_no,
            'amount_paid' => $this->amount_paid,
            'currency' => config('munaqasa.currency.code'),
            'payment_reference' => $this->payment_reference,
            'notes' => $this->notes,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'points_credited' => $this->points_credited,
            'rejection_reason' => $this->rejection_reason,
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'payment_proof' => PrivateAttachmentResource::collection($this->whenLoaded('attachments')),
            'created_at' => $this->created_at?->toIso8601String(),
            $this->mergeWhen($isAdmin, fn () => [
                'merchant' => $this->whenLoaded('merchant', fn () => [
                    'id' => $this->merchant->id,
                    'name' => $this->merchant->name,
                    'phone' => $this->merchant->phone,
                    'business_name' => $this->merchant->relationLoaded('merchantProfile') ? $this->merchant->merchantProfile?->business_name : null,
                ]),
                'admin_notes' => $this->admin_notes,
                'reviewed_by' => $this->whenLoaded('reviewedByAdmin', fn () => $this->reviewedByAdmin ? ['id' => $this->reviewedByAdmin->id, 'name' => $this->reviewedByAdmin->name] : null),
                'wallet_transaction_id' => $this->wallet_transaction_id,
            ]),
        ];
    }
}
