<?php

use App\Enums\ServiceRequestStatus;
use App\Models\AdminAuditLog;
use App\Models\ServiceRequest;

it('finds a request by its reference number and includes the customer', function () {
    actingAsAdmin();
    $serviceRequest = ServiceRequest::factory()->published()->create();
    ServiceRequest::factory()->published()->create();

    $this->getJson('/api/admin/requests?search='.$serviceRequest->fresh()->reference_no)
        ->assertOk()
        ->assertJsonPath('data.*.id', [$serviceRequest->id])
        ->assertJsonPath('data.0.customer.phone', $serviceRequest->customer->phone);
});

it('filters requests by status', function () {
    actingAsAdmin();
    ServiceRequest::factory()->published()->create();
    $expired = ServiceRequest::factory()->expired()->create();

    $this->getJson('/api/admin/requests?status=expired')->assertJsonPath('data.*.id', [$expired->id]);
});

it('shows the status history of a request', function () {
    actingAsAdmin();
    $serviceRequest = ServiceRequest::factory()->published()->create();
    $serviceRequest->statusHistories()->create(['from_status' => 'draft', 'to_status' => 'receiving_offers']);

    $this->getJson("/api/admin/requests/{$serviceRequest->id}")
        ->assertOk()
        ->assertJsonPath('data.status_histories.0.to_status', 'receiving_offers')
        ->assertJsonPath('data.status_histories.0.changed_by_type', 'system');
});

it('hides a request from merchants and records the reason', function () {
    actingAsAdmin();
    $serviceRequest = ServiceRequest::factory()->published()->create();

    $this->postJson("/api/admin/requests/{$serviceRequest->id}/hide", ['reason' => 'محتوى مخالف'])
        ->assertOk()
        ->assertJsonPath('data.is_hidden', true);

    expect(ServiceRequest::openForOffers()->count())->toBe(0)
        ->and(AdminAuditLog::sole())->action->toBe('service_request.hidden');
});

it('shows a hidden request again', function () {
    actingAsAdmin();
    $serviceRequest = ServiceRequest::factory()->published()->create(['is_hidden' => true, 'hidden_reason' => 'مخالف']);

    $this->deleteJson("/api/admin/requests/{$serviceRequest->id}/hide")->assertOk()->assertJsonPath('data.is_hidden', false);

    expect($serviceRequest->fresh()->hidden_reason)->toBeNull();
});

it('cancels an open request and logs who cancelled it', function () {
    $admin = actingAsAdmin();
    $serviceRequest = ServiceRequest::factory()->published()->create();

    $this->postJson("/api/admin/requests/{$serviceRequest->id}/cancel", ['reason' => 'طلب مكرر'])
        ->assertOk()
        ->assertJsonPath('data.status', 'cancelled');

    expect($serviceRequest->fresh())
        ->cancelled_by_admin_id->toBe($admin->id)
        ->cancellation_reason->toBe('طلب مكرر');
    $this->assertDatabaseHas('request_status_histories', [
        'service_request_id' => $serviceRequest->id,
        'to_status' => 'cancelled',
        'changed_by_type' => 'admin',
        'reason' => 'طلب مكرر',
    ]);
    expect(AdminAuditLog::sole()->action)->toBe('service_request.cancelled');
});

it('returns 409 when cancelling a request that can no longer be cancelled', function (ServiceRequestStatus $status) {
    actingAsAdmin();
    $serviceRequest = ServiceRequest::factory()->create();
    $serviceRequest->forceFill(['status' => $status])->save();

    $this->postJson("/api/admin/requests/{$serviceRequest->id}/cancel", ['reason' => 'سبب'])
        ->assertConflict()
        ->assertJsonPath('errors.code', 'invalid_status_transition');

    expect($serviceRequest->fresh()->status)->toBe($status)
        ->and(AdminAuditLog::count())->toBe(0);
})->with([ServiceRequestStatus::Selected, ServiceRequestStatus::Completed, ServiceRequestStatus::Cancelled]);

it('requires a reason to cancel with 422', function () {
    actingAsAdmin();
    $serviceRequest = ServiceRequest::factory()->published()->create();

    $this->postJson("/api/admin/requests/{$serviceRequest->id}/cancel")->assertJsonValidationErrors('reason');
});
