<?php

use App\Models\Area;
use App\Models\Category;
use App\Models\MerchantProfile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('reports an incomplete profile for a new merchant', function () {
    actingAsMerchant();

    $this->getJson('/api/merchant/profile')
        ->assertOk()
        ->assertJsonPath('data.is_completed', false)
        ->assertJsonPath('data.profile', null);
});

it('creates the business profile with its categories and normalized phone numbers', function () {
    Storage::fake('public');
    $merchant = actingAsMerchant();
    $area = Area::factory()->create();
    $categories = Category::factory()->count(2)->create();

    $this->putJson('/api/merchant/profile', [
        'business_name' => 'مؤسسة النور للصيانة',
        'city_id' => $area->city_id,
        'area_id' => $area->id,
        'contact_phone' => '0933111222',
        'whatsapp' => '963944555666',
        'logo' => UploadedFile::fake()->image('logo.png'),
        'category_ids' => $categories->pluck('id')->all(),
    ])
        ->assertOk()
        ->assertJsonPath('data.is_completed', true)
        ->assertJsonPath('data.profile.verification_status', 'not_verified')
        ->assertJsonPath('data.profile.contact_phone', '+963933111222')
        ->assertJsonCount(2, 'data.profile.categories');

    $profile = MerchantProfile::sole();

    expect($profile->user_id)->toBe($merchant->id)
        ->and($profile->whatsapp)->toBe('+963944555666');
    Storage::disk('public')->assertExists($profile->logo_path);
});

it('updates the existing profile and replaces its categories and logo', function () {
    Storage::fake('public');
    $merchant = actingAsMerchant();
    $profile = MerchantProfile::factory()->for($merchant)->create(['logo_path' => 'merchant-logos/old.png']);
    Storage::disk('public')->put('merchant-logos/old.png', 'old');
    $profile->categories()->attach(Category::factory()->create());
    $newCategory = Category::factory()->create();

    $this->putJson('/api/merchant/profile', [
        'business_name' => 'اسم جديد',
        'city_id' => $profile->city_id,
        'area_id' => $profile->area_id,
        'logo' => UploadedFile::fake()->image('logo.png'),
        'category_ids' => [$newCategory->id],
    ])->assertOk();

    expect(MerchantProfile::count())->toBe(1)
        ->and($profile->fresh()->categories->pluck('id')->all())->toBe([$newCategory->id]);
    Storage::disk('public')->assertMissing('merchant-logos/old.png');
});

it('does not let the merchant change its own verification status', function () {
    $merchant = actingAsMerchant();
    $area = Area::factory()->create();

    $this->putJson('/api/merchant/profile', [
        'business_name' => 'مؤسسة النور',
        'city_id' => $area->city_id,
        'area_id' => $area->id,
        'category_ids' => [Category::factory()->create()->id],
        'verification_status' => 'verified',
    ])->assertOk()->assertJsonPath('data.profile.verification_status', 'not_verified');
});

it('rejects an inactive category with 422', function () {
    actingAsMerchant();
    $area = Area::factory()->create();

    $this->putJson('/api/merchant/profile', [
        'business_name' => 'مؤسسة النور',
        'city_id' => $area->city_id,
        'category_ids' => [Category::factory()->inactive()->create()->id],
    ])->assertJsonValidationErrors('category_ids.0');
});
