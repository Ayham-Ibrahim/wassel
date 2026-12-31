<?php

use App\Models\Admin;
use App\Models\Area;
use App\Models\Category;
use App\Models\City;
use App\Models\OfferDurationOption;
use App\Models\ServiceType;
use App\Models\SystemSetting;
use Database\Seeders\AdminSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;

it('does not duplicate records when seeded twice', function () {
    $this->seed(DatabaseSeeder::class);

    $counts = fn () => [
        Admin::count(), City::count(), Area::count(), Category::count(),
        ServiceType::count(), OfferDurationOption::count(), SystemSetting::count(),
    ];
    $firstRun = $counts();

    $this->seed(DatabaseSeeder::class);

    expect($counts())->toBe($firstRun)
        ->and($firstRun)->each->toBeGreaterThan(0);
});

it('creates the super admin with the configured credentials', function () {
    config([
        'munaqasa.super_admin.email' => 'owner@munaqasa.test',
        'munaqasa.super_admin.password' => 'configured-secret',
    ]);

    $this->seed(AdminSeeder::class);

    $admin = Admin::where('email', 'owner@munaqasa.test')->sole();

    expect($admin->is_super_admin)->toBeTrue()
        ->and(Hash::check('configured-secret', $admin->password))->toBeTrue();
});

it('generates a random super admin password when none is configured', function () {
    config(['munaqasa.super_admin.password' => null]);

    $this->seed(AdminSeeder::class);

    expect(Hash::check('', Admin::sole()->password))->toBeFalse()
        ->and(Hash::check('password', Admin::sole()->password))->toBeFalse();
});
