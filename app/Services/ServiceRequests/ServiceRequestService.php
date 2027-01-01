<?php

namespace App\Services\ServiceRequests;

use App\Enums\CategoryFieldType;
use App\Enums\OfferStatus;
use App\Enums\ServiceRequestStatus;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\Admin;
use App\Models\Category;
use App\Models\CategoryField;
use App\Models\OfferDurationOption;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ServiceRequestService
{
    /**
     * Relations every detailed request response needs.
     */
    public const DETAIL_RELATIONS = ['mainCategory', 'category', 'serviceType', 'city', 'area', 'attachments', 'answers'];

    /**
     * Relations a request list item needs.
     */
    public const LIST_RELATIONS = ['mainCategory', 'category', 'serviceType', 'city', 'area', 'attachments'];

    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * Create a request and publish it immediately so it starts receiving offers.
     *
     * @param  array<string, mixed>  $data  Validated input from StoreServiceRequestRequest.
     * @param  array<int, UploadedFile>  $images
     */
    public function createAndPublish(User $customer, array $data, array $images = []): ServiceRequest
    {
        $subcategory = Category::findOrFail($data['category_id']);
        $durationHours = OfferDurationOption::findOrFail($data['offer_duration_option_id'])->hours;
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($customer, $data, $images, $subcategory, $durationHours, &$storedPaths): ServiceRequest {
                $serviceRequest = $customer->serviceRequests()->create([
                    'main_category_id' => $subcategory->parent_id,
                    'category_id' => $subcategory->id,
                    'service_type_id' => $data['service_type_id'],
                    'city_id' => $data['city_id'],
                    'area_id' => $data['area_id'] ?? null,
                    'address_details' => $data['address_details'] ?? null,
                    'latitude' => $data['latitude'] ?? null,
                    'longitude' => $data['longitude'] ?? null,
                    'title' => $data['title'],
                    'description' => $data['description'],
                    'is_urgent' => $data['is_urgent'] ?? false,
                    'offer_duration_hours' => $durationHours,
                ]);

                $this->storeAnswers($serviceRequest, $subcategory, $data['answers'] ?? []);

                foreach ($images as $sortOrder => $image) {
                    $path = $image->store("service-requests/{$serviceRequest->id}", 'public');
                    $storedPaths[] = $path;

                    $serviceRequest->attachments()->create([
                        'collection' => 'images',
                        'disk' => 'public',
                        'path' => $path,
                        'original_name' => mb_substr($image->getClientOriginalName(), 0, 255),
                        'mime_type' => $image->getMimeType(),
                        'size' => $image->getSize(),
                        'sort_order' => $sortOrder,
                    ]);
                }

                $serviceRequest->published_at = now();
                $serviceRequest->offers_deadline_at = now()->addHours($durationHours);
                $serviceRequest->save();

                $this->transition($serviceRequest, ServiceRequestStatus::ReceivingOffers, $customer);

                return $serviceRequest;
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($storedPaths);

            throw $exception;
        }
    }

    /**
     * Move the request to a new status and log the change. The row is locked so concurrent
     * workflows (e.g. the expiry job and an admin cancellation) cannot both apply.
     *
     * @throws InvalidStatusTransitionException
     */
    public function transition(ServiceRequest $serviceRequest, ServiceRequestStatus $to, ?Model $actor = null, ?string $reason = null): ServiceRequest
    {
        return DB::transaction(function () use ($serviceRequest, $to, $actor, $reason): ServiceRequest {
            $from = ServiceRequest::whereKey($serviceRequest->id)->lockForUpdate()->firstOrFail(['id', 'status'])->status;

            if (! $from->canTransitionTo($to)) {
                throw new InvalidStatusTransitionException($from, $to);
            }

            $serviceRequest->status = $to;
            $serviceRequest->save();

            $serviceRequest->statusHistories()->create([
                'from_status' => $from,
                'to_status' => $to,
                'changed_by_type' => $actor?->getMorphClass(),
                'changed_by_id' => $actor?->getKey(),
                'reason' => $reason,
            ]);

            return $serviceRequest;
        });
    }

    /**
     * Close the offers window once the deadline has passed. The offers count is read under the row lock
     * so an offer committed at the last moment still lands the request in awaiting selection.
     *
     * @throws InvalidStatusTransitionException
     */
    public function closeOffersWindow(ServiceRequest $serviceRequest): ServiceRequest
    {
        return DB::transaction(function () use ($serviceRequest): ServiceRequest {
            $offersCount = (int) ServiceRequest::whereKey($serviceRequest->id)->lockForUpdate()->value('offers_count');

            return $this->transition($serviceRequest, ServiceRequestStatus::afterDeadline($offersCount), reason: 'انتهت مدة استقبال العروض');
        });
    }

    /**
     * Reopen the request in a new offers cycle with a fresh deadline. Offers of earlier cycles stay
     * stored for the record but can no longer be selected (decision 3, v1.2).
     *
     * @throws InvalidStatusTransitionException
     */
    public function reopen(ServiceRequest $serviceRequest, ?Model $actor = null, ?string $reason = null): ServiceRequest
    {
        return DB::transaction(function () use ($serviceRequest, $actor, $reason): ServiceRequest {
            $from = ServiceRequest::whereKey($serviceRequest->id)->lockForUpdate()->firstOrFail(['id', 'status'])->status;

            if (! $from->reopensInNewCycle()) {
                throw new InvalidStatusTransitionException($from, ServiceRequestStatus::ReceivingOffers);
            }

            $serviceRequest->offers()
                ->where('cycle', $serviceRequest->cycle)
                ->whereIn('status', [OfferStatus::Pending, OfferStatus::NotSelected])
                ->update(['status' => OfferStatus::Expired, 'updated_at' => now()]);

            $serviceRequest->forceFill([
                'cycle' => $serviceRequest->cycle + 1,
                'offers_count' => 0,
                'offers_deadline_at' => now()->addHours($serviceRequest->offer_duration_hours),
            ]);

            return $this->transition($serviceRequest, ServiceRequestStatus::ReceivingOffers, $actor, $reason ?? 'إعادة فتح الطلب لدورة عروض جديدة');
        });
    }

    /**
     * Hide a request that violates the platform rules. Hidden requests disappear from the merchant app.
     */
    public function hide(Admin $admin, ServiceRequest $serviceRequest, string $reason): ServiceRequest
    {
        return $this->changeVisibility($admin, $serviceRequest, 'service_request.hidden', ['is_hidden' => true, 'hidden_reason' => $reason]);
    }

    public function unhide(Admin $admin, ServiceRequest $serviceRequest): ServiceRequest
    {
        return $this->changeVisibility($admin, $serviceRequest, 'service_request.unhidden', ['is_hidden' => false, 'hidden_reason' => null]);
    }

    /**
     * Cancel a request on the admin's decision. Only possible while no offer is selected.
     *
     * @throws InvalidStatusTransitionException
     */
    public function cancelByAdmin(Admin $admin, ServiceRequest $serviceRequest, string $reason): ServiceRequest
    {
        return DB::transaction(function () use ($admin, $serviceRequest, $reason): ServiceRequest {
            $previousStatus = $serviceRequest->status;

            $this->transition($serviceRequest, ServiceRequestStatus::Cancelled, $admin, $reason);

            $serviceRequest->offers()
                ->where('status', OfferStatus::Pending)
                ->update(['status' => OfferStatus::Expired, 'updated_at' => now()]);

            $serviceRequest->forceFill([
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
                'cancelled_by_admin_id' => $admin->id,
            ])->save();

            $this->auditLogger->record($admin, 'service_request.cancelled', $serviceRequest,
                ['status' => $previousStatus->value],
                ['status' => ServiceRequestStatus::Cancelled->value, 'cancellation_reason' => $reason],
            );

            return $serviceRequest;
        });
    }

    /**
     * Moderation columns are not mass assignable, so they are force-filled here and audited explicitly.
     *
     * @param  array{is_hidden: bool, hidden_reason: string|null}  $visibility
     */
    private function changeVisibility(Admin $admin, ServiceRequest $serviceRequest, string $action, array $visibility): ServiceRequest
    {
        return DB::transaction(function () use ($admin, $serviceRequest, $action, $visibility): ServiceRequest {
            $oldValues = ['is_hidden' => $serviceRequest->is_hidden, 'hidden_reason' => $serviceRequest->hidden_reason];

            $serviceRequest->forceFill($visibility)->save();

            $this->auditLogger->record($admin, $action, $serviceRequest, $oldValues, $visibility);

            return $serviceRequest;
        });
    }

    /**
     * @param  array<string, mixed>  $answers  Keyed by field key, already validated against the applicable fields.
     */
    private function storeAnswers(ServiceRequest $serviceRequest, Category $subcategory, array $answers): void
    {
        $fields = CategoryField::active()
            ->applicableTo($subcategory, $serviceRequest->service_type_id)
            ->get()
            ->keyBy('key');

        foreach ($answers as $key => $value) {
            $field = $fields->get($key);

            if (! $field || $value === null || $value === '' || $value === []) {
                continue;
            }

            $serviceRequest->answers()->create([
                'category_field_id' => $field->id,
                'field_key_snapshot' => $field->key,
                'field_label_snapshot' => $field->label,
                'value' => match ($field->type) {
                    CategoryFieldType::Number => $value + 0,
                    CategoryFieldType::Checkbox => filter_var($value, FILTER_VALIDATE_BOOLEAN),
                    default => $value,
                },
            ]);
        }
    }
}
