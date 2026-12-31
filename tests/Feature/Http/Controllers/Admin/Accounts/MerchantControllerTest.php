<?php

use App\Models\AdminAuditLog;
use App\Models\Area;
use App\Models\Category;
use App\Models\City;
use App\Models\MerchantProfile;
use App\Models\User;

describe('index', function () {
    it('lists only merchants with their profiles', function () {
        actingAsAdmin();
        $profile = MerchantProfile::factory()->create();
        User::factory()->customer()->create();

        $this->getJson(route('admin.merchants.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $profile->user_id)
            ->assertJsonPath('data.0.merchant_profile.business_name', $profile->business_name);
    });

    it('searches by business name', function () {
        actingAsAdmin();
        $match = MerchantProfile::factory()->create(['business_name' => 'مؤسسة النور']);
        MerchantProfile::factory()->create(['business_name' => 'ورشة الأمل']);

        $this->getJson(route('admin.merchants.index', ['search' => 'النور']))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->user_id);
    });

    it('filters by verification status, city and category', function () {
        actingAsAdmin();
        $category = Category::factory()->create();
        $verified = MerchantProfile::factory()->verified()->create();
        $verified->categories()->attach($category);
        $other = MerchantProfile::factory()->create();

        $this->getJson(route('admin.merchants.index', ['verification_status' => 'verified']))
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $verified->user_id);
        $this->getJson(route('admin.merchants.index', ['city_id' => $other->city_id]))
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $other->user_id);
        $this->getJson(route('admin.merchants.index', ['category_id' => $category->id]))
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $verified->user_id);
    });

    it('filters merchants that have not completed their profile', function () {
        actingAsAdmin();
        MerchantProfile::factory()->create();
        $withoutProfile = User::factory()->merchant()->create();

        $this->getJson(route('admin.merchants.index', ['has_profile' => 0]))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $withoutProfile->id)
            ->assertJsonPath('data.0.merchant_profile', null);
    });
});

describe('show', function () {
    it('shows the profile with categories, city and area', function () {
        actingAsAdmin();
        $profile = MerchantProfile::factory()->create();
        $profile->categories()->attach(Category::factory()->create());

        $this->getJson(route('admin.merchants.show', $profile->user_id))
            ->assertOk()
            ->assertJsonPath('data.merchant_profile.city.id', $profile->city_id)
            ->assertJsonCount(1, 'data.merchant_profile.categories');
    });

    it('returns 404 for a customer id', function () {
        actingAsAdmin();

        $this->getJson(route('admin.merchants.show', User::factory()->customer()->create()))->assertNotFound();
    });
});

describe('update', function () {
    it('updates the user name and profile fields with separate audit entries', function () {
        actingAsAdmin();
        $profile = MerchantProfile::factory()->create();
        $city = City::factory()->create();
        $area = Area::factory()->for($city)->create();

        $this->patchJson(route('admin.merchants.update', $profile->user_id), [
            'name' => 'اسم جديد',
            'business_name' => 'متجر جديد',
            'city_id' => $city->id,
            'area_id' => $area->id,
            'contact_phone' => '0933333333',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'اسم جديد')
            ->assertJsonPath('data.merchant_profile.business_name', 'متجر جديد')
            ->assertJsonPath('data.merchant_profile.area.id', $area->id)
            ->assertJsonPath('data.merchant_profile.contact_phone', '+963933333333');

        expect(AdminAuditLog::pluck('action')->all())->toEqualCanonicalizing(['merchant.updated', 'merchant_profile.updated']);
    });

    it('rejects an area outside the merchant city', function () {
        actingAsAdmin();
        $profile = MerchantProfile::factory()->create();
        $foreignArea = Area::factory()->create();

        $this->patchJson(route('admin.merchants.update', $profile->user_id), ['area_id' => $foreignArea->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('area_id');
    });

    it('refuses profile fields before the merchant completes a profile', function () {
        actingAsAdmin();
        $merchant = User::factory()->merchant()->create();

        $this->patchJson(route('admin.merchants.update', $merchant), ['business_name' => 'متجر'])
            ->assertConflict()
            ->assertJsonPath('errors.code', 'profile_not_completed');

        $this->patchJson(route('admin.merchants.update', $merchant), ['name' => 'اسم'])->assertOk();
    });
});
