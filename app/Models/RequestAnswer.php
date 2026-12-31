<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A customer's answer to a dynamic category field. The field key and label are
 * snapshotted so the answer stays readable if the field is later edited.
 */
#[Fillable(['service_request_id', 'category_field_id', 'field_key_snapshot', 'field_label_snapshot', 'value'])]
class RequestAnswer extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'json',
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
     * @return BelongsTo<CategoryField, $this>
     */
    public function categoryField(): BelongsTo
    {
        return $this->belongsTo(CategoryField::class);
    }
}
