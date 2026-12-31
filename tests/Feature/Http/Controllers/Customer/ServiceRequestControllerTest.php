<?php

use App\Models\Area;
use App\Models\CategoryField;
use App\Models\City;
use App\Models\OfferDurationOption;
use App\Models\ServiceRequest;
use App\Models\ServiceType;
use App\Models\SystemSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * A valid create-request payload for the given service type (a fresh area and duration are created).
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function requestPayload(ServiceType $serviceType, array $overrides = []): array
{
    $area = Area::factory()->create();

    return [
        'category_id' => $serviceType->category_id,
        'service_type_id' => $serviceType->id,
        'city_id' => $area->city_id,
        'area_id' => $area->id,
        'address_details' => 'شارع الجلاء، بناء 4',
        'title' => 'تركيب سخان كهربائي',
        'description' => 'أحتاج تركيب سخان 80 لتر في الحمام',
        'is_urgent' => true,
        'offer_duration_option_id' => OfferDurationOption::factory()->create(['hours' => 48])->id,
        ...$overrides,
    ];
}

describe('store', function () {
    it('publishes the request and opens it for offers until the deadline', function () {
        Storage::fake('public');
        $this->freezeSecond();
        $customer = actingAsCustomer();
        $serviceType = ServiceType::factory()->create();

        $response = $this->postJson('/api/customer/requests', requestPayload($serviceType, [
            'images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')],
        ]))->assertCreated()
            ->assertJsonPath('data.status', 'receiving_offers')
            ->assertJsonPath('data.remaining_seconds', 48 * 3600)
            ->assertJsonCount(2, 'data.images');

        $serviceRequest = ServiceRequest::findOrFail($response->json('data.id'));

        expect($serviceRequest)
            ->customer_id->toBe($customer->id)
            ->main_category_id->toBe($serviceType->category->parent_id)
            ->offer_duration_hours->toBe(48)
            ->and($serviceRequest->offers_deadline_at->equalTo(now()->addHours(48)))->toBeTrue()
            ->and($serviceRequest->reference_no)->toStartWith('REQ-');

        $this->assertDatabaseHas('request_status_histories', [
            'service_request_id' => $serviceRequest->id,
            'from_status' => 'draft',
            'to_status' => 'receiving_offers',
            'changed_by_type' => 'user',
            'changed_by_id' => $customer->id,
        ]);
        Storage::disk('public')->assertExists($serviceRequest->attachments->pluck('path')->all());
    });

    it('stores dynamic answers with a snapshot of the field label', function () {
        actingAsCustomer();
        $serviceType = ServiceType::factory()->create();
        CategoryField::factory()->for($serviceType->category, 'category')->required()->create(['key' => 'heater_size', 'label' => 'سعة السخان', 'type' => 'number']);
        CategoryField::factory()->for($serviceType->category, 'category')->select(['أرضي', 'جداري'])->create(['key' => 'mounting']);

        $response = $this->postJson('/api/customer/requests', requestPayload($serviceType, [
            'answers' => ['heater_size' => '80', 'mounting' => 'جداري'],
        ]))->assertCreated();

        $response->assertJsonPath('data.answers.0', ['key' => 'heater_size', 'label' => 'سعة السخان', 'value' => 80]);
    });

    it('rejects a service type that is inactive or belongs to another subcategory with 422', function (Closure $makeServiceType) {
        actingAsCustomer();
        $serviceType = ServiceType::factory()->create();
        $chosen = $makeServiceType($serviceType);

        $this->postJson('/api/customer/requests', requestPayload($serviceType, ['service_type_id' => $chosen->id]))
            ->assertJsonValidationErrors('service_type_id');
    })->with([
        'inactive' => [fn (ServiceType $base) => ServiceType::factory()->for($base->category, 'category')->inactive()->create()],
        'another subcategory' => [fn (ServiceType $base) => ServiceType::factory()->create()],
    ]);

    it('rejects a subcategory whose main category is inactive with 422', function () {
        actingAsCustomer();
        $serviceType = ServiceType::factory()->create();
        $serviceType->category->parent->update(['is_active' => false]);

        $this->postJson('/api/customer/requests', requestPayload($serviceType))->assertJsonValidationErrors('category_id');
    });

    it('requires an area when the city has active areas', function () {
        actingAsCustomer();
        $serviceType = ServiceType::factory()->create();
        $payload = requestPayload($serviceType);

        $this->postJson('/api/customer/requests', [...$payload, 'area_id' => null])->assertJsonValidationErrors('area_id');
    });

    it('accepts a city without areas', function () {
        actingAsCustomer();
        $serviceType = ServiceType::factory()->create();

        $this->postJson('/api/customer/requests', requestPayload($serviceType, [
            'city_id' => City::factory()->create()->id,
            'area_id' => null,
        ]))->assertCreated();
    });

    it('rejects an area from another city with 422', function () {
        actingAsCustomer();
        $serviceType = ServiceType::factory()->create();

        $this->postJson('/api/customer/requests', requestPayload($serviceType, ['area_id' => Area::factory()->create()->id]))
            ->assertJsonValidationErrors('area_id');
    });

    it('validates answers against the field definitions', function (array $answers, string $errorKey) {
        actingAsCustomer();
        $serviceType = ServiceType::factory()->create();
        CategoryField::factory()->for($serviceType->category, 'category')->required()->create([
            'key' => 'heater_size', 'type' => 'number', 'validation_rules' => ['min' => 10, 'max' => 200],
        ]);
        CategoryField::factory()->for($serviceType->category, 'category')->create([
            'key' => 'extras', 'type' => 'multi_select', 'options' => ['تمديد', 'فك قديم'],
        ]);

        $this->postJson('/api/customer/requests', requestPayload($serviceType, ['answers' => $answers]))
            ->assertJsonValidationErrors($errorKey);
    })->with([
        'missing required field' => [['extras' => ['تمديد']], 'answers.heater_size'],
        'number above maximum' => [['heater_size' => 500], 'answers.heater_size'],
        'option not in the list' => [['heater_size' => 80, 'extras' => ['دهان']], 'answers.extras.0'],
        'unknown field key' => [['heater_size' => 80, 'colour' => 'أحمر'], 'answers'],
    ]);

    it('limits the number of images to the configured maximum', function () {
        actingAsCustomer();
        SystemSetting::create(['key' => 'requests.max_attachments', 'value' => 1]);
        $serviceType = ServiceType::factory()->create();

        $this->postJson('/api/customer/requests', requestPayload($serviceType, [
            'images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
        ]))->assertJsonValidationErrors('images');
    });

    it('forbids merchants from creating requests with 403', function () {
        actingAsMerchant();

        $this->postJson('/api/customer/requests', [])->assertForbidden();
    });
});

describe('index and show', function () {
    it('lists only the authenticated customer\'s requests', function () {
        $customer = actingAsCustomer();
        $own = ServiceRequest::factory()->published()->for($customer, 'customer')->create();
        ServiceRequest::factory()->published()->create();

        $this->getJson('/api/customer/requests')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$own->id])
            ->assertJsonPath('meta.total', 1);
    });

    it('filters the list by status', function () {
        $customer = actingAsCustomer();
        ServiceRequest::factory()->published()->for($customer, 'customer')->create();
        $expired = ServiceRequest::factory()->expired()->for($customer, 'customer')->create();

        $this->getJson('/api/customer/requests?status=expired')->assertJsonPath('data.*.id', [$expired->id]);
    });

    it('shows the owner the exact location of the request', function () {
        $customer = actingAsCustomer();
        $serviceRequest = ServiceRequest::factory()->published()->for($customer, 'customer')->create(['address_details' => 'شارع بغداد']);

        $this->getJson("/api/customer/requests/{$serviceRequest->id}")
            ->assertOk()
            ->assertJsonPath('data.address_details', 'شارع بغداد');
    });

    it('returns 404 for another customer\'s request', function () {
        actingAsCustomer();
        $foreign = ServiceRequest::factory()->published()->create();

        $this->getJson("/api/customer/requests/{$foreign->id}")->assertNotFound();
    });
});
