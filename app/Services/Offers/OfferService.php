<?php

namespace App\Services\Offers;

use App\Enums\OfferStatus;
use App\Enums\ServiceRequestStatus;
use App\Enums\WalletTransactionType;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\InsufficientBalanceException;
use App\Models\Offer;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Fees\CategoryFeeResolver;
use App\Services\ServiceRequests\ServiceRequestService;
use App\Services\Wallet\WalletService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Submitting, editing and withdrawing offers (SRS §6.6, §6.7).
 *
 * Every operation locks the service request row first, so an offer cannot slip in after the
 * deadline job or an admin closed the request, and the offer fee is charged in the same database
 * transaction as the offer is created: never a fee without an offer, or an offer without its fee.
 */
class OfferService
{
    public const DETAIL_RELATIONS = ['merchant.merchantProfile.city', 'merchant.merchantProfile.area', 'attachments'];

    public function __construct(
        private readonly WalletService $walletService,
        private readonly CategoryFeeResolver $feeResolver,
        private readonly ServiceRequestService $serviceRequestService,
    ) {}

    /**
     * @param  array{amount: numeric, execution_days: int, description: string, terms?: string|null}  $data
     * @param  array<int, UploadedFile>  $attachments
     *
     * @throws BusinessRuleException|InsufficientBalanceException
     */
    public function submit(User $merchant, ServiceRequest $serviceRequest, array $data, array $attachments = []): Offer
    {
        if (! $merchant->merchantProfile()->exists()) {
            throw new BusinessRuleException('يرجى استكمال الملف التجاري قبل تقديم العروض', 'profile_not_completed');
        }

        $storedPaths = [];

        try {
            return DB::transaction(function () use ($merchant, $serviceRequest, $data, $attachments, &$storedPaths): Offer {
                $locked = $this->lockOpenRequest($serviceRequest);

                if ($locked->customer->phone === $merchant->phone) {
                    throw new BusinessRuleException('لا يمكنك تقديم عرض على طلبك الشخصي', 'own_request');
                }

                if ($locked->offers()->where('merchant_id', $merchant->id)->where('cycle', $locked->cycle)->exists()) {
                    throw new BusinessRuleException('لقد قدمت عرضاً على هذا الطلب مسبقاً، يمكنك تعديله بدلاً من تقديم عرض جديد', 'offer_already_submitted');
                }

                $fee = $this->feeResolver->offerFeeFor($locked->category);

                $offer = new Offer($data);
                $offer->forceFill([
                    'service_request_id' => $locked->id,
                    'merchant_id' => $merchant->id,
                    'cycle' => $locked->cycle,
                    'status' => OfferStatus::Pending,
                    'fee_points' => $fee,
                ])->save();

                if ($fee > 0) {
                    $transaction = $this->walletService->debit(
                        $merchant,
                        $fee,
                        WalletTransactionType::OfferFee,
                        source: $offer,
                        description: "رسوم تقديم عرض على الطلب {$locked->reference_no}",
                        idempotencyKey: "offer_fee:{$offer->id}",
                    );
                    $offer->forceFill(['fee_transaction_id' => $transaction->id])->save();
                }

                foreach (array_values($attachments) as $index => $file) {
                    $path = $file->store("offers/{$offer->id}", 'public');
                    $storedPaths[] = $path;

                    $offer->attachments()->create([
                        'collection' => 'attachments',
                        'disk' => 'public',
                        'path' => $path,
                        'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                        'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                        'size' => $file->getSize(),
                        'sort_order' => $index,
                    ]);
                }

                $locked->forceFill(['offers_count' => $locked->offers_count + 1])->save();

                if (in_array($locked->status, [ServiceRequestStatus::Published, ServiceRequestStatus::ReceivingOffers], true)) {
                    $this->serviceRequestService->transition($locked, ServiceRequestStatus::OffersReceived, $merchant, 'وصول أول عرض');
                }

                return $offer;
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($storedPaths);

            throw $exception;
        }
    }

    /**
     * Edit a pending offer while the request still accepts offers. No fee is charged again.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Offer $offer, array $data): Offer
    {
        return DB::transaction(function () use ($offer, $data): Offer {
            $this->lockEditableOffer($offer);

            $offer->fill($data)->save();

            return $offer;
        });
    }

    /**
     * Withdraw a pending offer. The offer fee is not refunded (SRS BR-08).
     */
    public function withdraw(Offer $offer): Offer
    {
        return DB::transaction(function () use ($offer): Offer {
            $serviceRequest = $this->lockEditableOffer($offer);

            $offer->forceFill(['status' => OfferStatus::Withdrawn, 'withdrawn_at' => now()])->save();

            $remainingOffers = max(0, $serviceRequest->offers_count - 1);
            $serviceRequest->forceFill(['offers_count' => $remainingOffers])->save();

            if ($remainingOffers === 0 && $serviceRequest->status === ServiceRequestStatus::OffersReceived) {
                $this->serviceRequestService->transition($serviceRequest, ServiceRequestStatus::ReceivingOffers, $offer->merchant, 'سحب آخر عرض على الطلب');
            }

            return $offer;
        });
    }

    /**
     * @throws BusinessRuleException
     */
    private function lockOpenRequest(ServiceRequest $serviceRequest): ServiceRequest
    {
        $locked = ServiceRequest::whereKey($serviceRequest->id)->lockForUpdate()->with(['customer', 'category'])->firstOrFail();

        if ($locked->is_hidden || ! $locked->status->isAcceptingOffers() || $locked->offers_deadline_at?->isPast() !== false) {
            throw new BusinessRuleException('انتهت مدة استقبال العروض على هذا الطلب أو لم يعد متاحاً', 'request_not_accepting_offers');
        }

        return $locked;
    }

    /**
     * @throws BusinessRuleException
     */
    private function lockEditableOffer(Offer $offer): ServiceRequest
    {
        $serviceRequest = ServiceRequest::whereKey($offer->service_request_id)->lockForUpdate()->firstOrFail();
        $offer->refresh();

        if (! $offer->isPending() || $offer->cycle !== $serviceRequest->cycle) {
            throw new BusinessRuleException('لا يمكن تعديل هذا العرض أو سحبه في حالته الحالية', 'offer_not_editable', context: ['offer_status' => $offer->status->value]);
        }

        if ($serviceRequest->is_hidden || ! $serviceRequest->status->isAcceptingOffers() || $serviceRequest->offers_deadline_at?->isPast() !== false) {
            throw new BusinessRuleException('انتهت مدة استقبال العروض، لا يمكن تعديل العرض أو سحبه', 'request_not_accepting_offers');
        }

        return $serviceRequest;
    }
}
