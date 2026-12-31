<?php

use App\Models\ServiceRequest;

it('answers a missing record with the not found envelope', function () {
    actingAsCustomer();
    $someoneElsesRequest = ServiceRequest::factory()->create();

    $this->getJson(route('customer.requests.show', $someoneElsesRequest))
        ->assertNotFound()
        ->assertExactJson([
            'status' => 'error',
            'message' => 'العنصر المطلوب غير موجود',
            'errors' => ['code' => 'not_found'],
        ]);
});

it('answers an unknown api route with the route not found envelope', function () {
    $this->getJson('/api/does-not-exist')
        ->assertNotFound()
        ->assertExactJson(['status' => 'error', 'message' => 'الرابط المطلوب غير موجود']);
});
