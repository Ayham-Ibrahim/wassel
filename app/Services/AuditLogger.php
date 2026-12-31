<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\AdminAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

/**
 * Writes the append-only admin audit trail (SRS §8.18).
 */
class AuditLogger
{
    public function __construct(private readonly Request $request) {}

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function record(Admin $admin, string $action, ?Model $auditable = null, ?array $oldValues = null, ?array $newValues = null): AdminAuditLog
    {
        return AdminAuditLog::create([
            'admin_id' => $admin->id,
            'action' => $action,
            'auditable_type' => $auditable?->getMorphClass(),
            'auditable_id' => $auditable?->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $this->request->ip(),
            'user_agent' => $this->request->userAgent(),
        ]);
    }

    public function recordCreated(Admin $admin, string $action, Model $model): AdminAuditLog
    {
        return $this->record($admin, $action, $model, null, Arr::except($model->getAttributes(), ['created_at', 'updated_at']));
    }

    /**
     * Fill and save the model, logging only the attributes that actually changed.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function recordUpdate(Admin $admin, string $action, Model $model, array $attributes): Model
    {
        $model->fill($attributes);

        $changedKeys = array_keys(Arr::except($model->getDirty(), ['updated_at']));

        if ($changedKeys === []) {
            return $model;
        }

        $oldValues = Arr::only($model->getRawOriginal(), $changedKeys);
        $model->save();

        $this->record($admin, $action, $model, $oldValues, Arr::only($model->getAttributes(), $changedKeys));

        return $model;
    }

    public function recordDeleted(Admin $admin, string $action, Model $model): AdminAuditLog
    {
        return $this->record($admin, $action, $model, Arr::except($model->getRawOriginal(), ['created_at', 'updated_at']));
    }
}
