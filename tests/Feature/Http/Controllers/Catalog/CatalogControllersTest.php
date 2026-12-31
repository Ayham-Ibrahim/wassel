<?php

use App\Models\Area;
use App\Models\Category;
use App\Models\CategoryField;
use App\Models\City;
use App\Models\OfferDurationOption;
use App\Models\ServiceType;

describe('categories', function () {
    it('returns active main categories in order with only their active subcategories', function () {
        $second = Category::factory()->create(['sort_order' => 2]);
        $first = Category::factory()->create(['sort_order' => 1]);
        Category::factory()->inactive()->create();
        $activeSub = Category::factory()->sub($first)->create();
        Category::factory()->sub($first)->inactive()->create();

        $response = $this->getJson('/api/categories')->assertOk();

        expect($response->json('data.*.id'))->toBe([$first->id, $second->id])
            ->and($response->json('data.0.children.*.id'))->toBe([$activeSub->id])
            ->and($response->json('data.0'))->not->toHaveKey('is_active');
    });
});

describe('service types', function () {
    it('lists only active service types and hides the internal price-insights flag', function () {
        $sub = Category::factory()->sub()->create();
        $active = ServiceType::factory()->for($sub, 'category')->create(['show_price_insights' => true]);
        ServiceType::factory()->for($sub, 'category')->inactive()->create();

        $response = $this->getJson("/api/categories/{$sub->id}/service-types")->assertOk();

        expect($response->json('data.*.id'))->toBe([$active->id])
            ->and($response->json('data.0'))->not->toHaveKey('show_price_insights');
    });

    it('returns 404 for a category the customer cannot choose', function (Category $category) {
        $this->getJson("/api/categories/{$category->id}/service-types")
            ->assertNotFound()
            ->assertJsonPath('status', 'error');
    })->with([
        'a main category' => fn () => Category::factory()->create(),
        'an inactive subcategory' => fn () => Category::factory()->sub()->inactive()->create(),
        'a subcategory under an inactive main category' => fn () => Category::factory()->sub(Category::factory()->inactive()->create())->create(),
    ]);
});

describe('fields', function () {
    it('returns the general fields of the subcategory and its main category plus those of the chosen service type', function () {
        $sub = Category::factory()->sub()->create();
        $chosenType = ServiceType::factory()->for($sub, 'category')->create();
        $otherType = ServiceType::factory()->for($sub, 'category')->create();

        $mainField = CategoryField::factory()->for($sub->parent, 'category')->create(['sort_order' => 1]);
        $subField = CategoryField::factory()->for($sub, 'category')->create(['sort_order' => 2]);
        $typeField = CategoryField::factory()->for($sub, 'category')->create(['service_type_id' => $chosenType->id, 'sort_order' => 3]);
        CategoryField::factory()->for($sub, 'category')->create(['service_type_id' => $otherType->id]);
        CategoryField::factory()->for($sub, 'category')->create(['is_active' => false]);

        $this->getJson("/api/categories/{$sub->id}/fields?service_type_id={$chosenType->id}")
            ->assertOk()
            ->assertJsonPath('data.*.id', [$mainField->id, $subField->id, $typeField->id]);

        $this->getJson("/api/categories/{$sub->id}/fields")
            ->assertJsonPath('data.*.id', [$mainField->id, $subField->id]);
    });
});

describe('locations', function () {
    it('lists only active cities', function () {
        $active = City::factory()->create();
        City::factory()->inactive()->create();

        $this->getJson('/api/cities')->assertOk()->assertJsonPath('data.*.id', [$active->id]);
    });

    it('lists only the active areas of an active city', function () {
        $city = City::factory()->create();
        $active = Area::factory()->for($city)->create();
        Area::factory()->for($city)->inactive()->create();

        $this->getJson("/api/cities/{$city->id}/areas")->assertOk()->assertJsonPath('data.*.id', [$active->id]);
    });

    it('returns 404 for the areas of an inactive city', function () {
        $city = City::factory()->inactive()->create();

        $this->getJson("/api/cities/{$city->id}/areas")->assertNotFound();
    });
});

it('lists only the active offer duration options', function () {
    $active = OfferDurationOption::factory()->create();
    OfferDurationOption::factory()->create(['is_active' => false]);

    $this->getJson('/api/offer-duration-options')->assertOk()->assertJsonPath('data.*.id', [$active->id]);
});

describe('search', function () {
    it('finds available subcategories and service types by name', function () {
        $sub = Category::factory()->sub()->create(['name' => 'سباكة منزلية']);
        $serviceType = ServiceType::factory()->for($sub, 'category')->create(['name' => 'تركيب سخان']);
        ServiceType::factory()->for($sub, 'category')->inactive()->create(['name' => 'تركيب سخان شمسي']);

        $this->getJson('/api/catalog/search?q=سباكة')->assertOk()->assertJsonPath('data.categories.*.id', [$sub->id]);
        $this->getJson('/api/catalog/search?q=سخان')->assertOk()->assertJsonPath('data.service_types.*.id', [$serviceType->id]);
    });

    it('rejects a search term shorter than two characters with 422', function () {
        $this->getJson('/api/catalog/search?q=a')->assertUnprocessable()->assertJsonValidationErrors('q');
    });
});
