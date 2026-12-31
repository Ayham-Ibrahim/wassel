<?php

namespace App\Models;

use App\Enums\ServiceRequestStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Append-only log of request status transitions. `changed_by` is a user, an admin,
 * or null when the system made the change (e.g. the expiry job).
 */
#[Fillable(['service_request_id', 'from_status', 'to_status', 'changed_by_type', 'changed_by_id', 'reason'])]
class RequestStatusHistory extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_status' => ServiceRequestStatus::class,
            'to_status' => ServiceRequestStatus::class,
        ];
    }

    /**
     * @return BelongsTo<ServiceRequest, $this>
     */
    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function changedBy(): MorphTo
    {
        return $this->morphTo();
    }
}
