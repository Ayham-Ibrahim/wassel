<?php

use App\Enums\ServiceRequestStatus;
use App\Models\AdminAuditLog;
use App\Models\ServiceRequest;
use App\Models\User;

describe('index', function () {
    it('lists only customers with their request counts', function () {
        actingAsAdmin();
        $customer = User::factory()->customer()->create();
        ServiceRequest::factory()->count(2)->for($customer, 'customer')->create();
        User::factory()->merchant()->create();

        $this->getJson(route('admin.customers.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $customer->id)
            ->assertJsonPath('data.0.service_requests_count', 2)
            ->assertJsonPath('meta.total', 1);
    });

    it('searches by name or phone and filters by status', function () {
        actingAsAdmin();
        $ahmad = User::factory()->customer()->create(['name' => 'أحمد', 'phone' => '+963911111111']);
        $sami = User::factory()->customer()->suspended()->create(['name' => 'سامي', 'phone' => '+963922222222']);

        $this->getJson(route('admin.customers.index', ['search' => 'أحمد']))
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $ahmad->id);
        $this->getJson(route('admin.customers.index', ['search' => '922222']))
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $sami->id);
        $this->getJson(route('admin.customers.index', ['status' => 'suspended']))
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $sami->id)
            ->assertJsonPath('data.0.suspension_reason', $sami->suspension_reason);
    });

    it('filters by registration date', function () {
        actingAsAdmin();
        User::factory()->customer()->create(['created_at' => now()->subDays(10)]);
        $recent = User::factory()->customer()->create();

        $this->getJson(route('admin.customers.index', ['from' => now()->subDay()->toDateString()]))
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $recent->id);
    });

    it('is forbidden for non-admin tokens', function () {
        actingAsCustomer();

        $this->getJson(route('admin.customers.index'))->assertForbidden();
    });
});

describe('show', function () {
    it('shows the customer with requests grouped by status', function () {
        actingAsAdmin();
        $customer = User::factory()->customer()->create();
        ServiceRequest::factory()->published()->for($customer, 'customer')->create();
        ServiceRequest::factory()->expired()->for($customer, 'customer')->create();

        $this->getJson(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertJsonPath('data.customer.id', $customer->id)
            ->assertJsonPath('data.customer.service_requests_count', 2)
            ->assertJsonPath('data.requests_by_status.'.ServiceRequestStatus::ReceivingOffers->value, 1)
            ->assertJsonPath('data.requests_by_status.'.ServiceRequestStatus::Expired->value, 1)
            ->assertJsonCount(2, 'data.recent_requests');
    });

    it('returns 404 for a merchant id', function () {
        actingAsAdmin();
        $merchant = User::factory()->merchant()->create();

        $this->getJson(route('admin.customers.show', $merchant))->assertNotFound();
    });
});

describe('update', function () {
    it('updates the name and audits the change', function () {
        $admin = actingAsAdmin();
        $customer = User::factory()->customer()->create(['name' => 'قديم']);

        $this->patchJson(route('admin.customers.update', $customer), ['name' => 'جديد'])
            ->assertOk()
            ->assertJsonPath('data.name', 'جديد');

        expect($customer->refresh()->name)->toBe('جديد')
            ->and(AdminAuditLog::sole())
            ->admin_id->toBe($admin->id)
            ->action->toBe('customer.updated');
    });

    it('requires a name', function () {
        actingAsAdmin();
        $customer = User::factory()->customer()->create();

        $this->patchJson(route('admin.customers.update', $customer), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    });
});
