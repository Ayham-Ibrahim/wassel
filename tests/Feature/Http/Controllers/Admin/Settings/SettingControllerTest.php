<?php

use App\Models\AdminAuditLog;
use App\Models\SystemSetting;
use App\Services\Settings\SettingService;
use Database\Seeders\SystemSettingSeeder;

beforeEach(function () {
    $this->seed(SystemSettingSeeder::class);
});

it('lists every setting with its description', function () {
    actingAsAdmin();

    $this->getJson(route('admin.settings.index'))
        ->assertOk()
        ->assertJsonFragment(['key' => 'requests.max_attachments', 'value' => 5, 'group' => 'requests']);
});

it('updates nested settings, normalizes phones and audits only changed values', function () {
    $admin = actingAsAdmin();

    $this->patchJson(route('admin.settings.update'), [
        'support' => ['phone' => '0911111111', 'email' => 'help@example.com'],
        'requests' => ['max_attachments' => 5],
    ])
        ->assertOk()
        ->assertJsonFragment(['key' => 'support.phone', 'value' => '+963911111111']);

    expect(SystemSetting::firstWhere('key', 'support.email')->value)->toBe('help@example.com')
        ->and(AdminAuditLog::where('admin_id', $admin->id)->count())->toBe(2);
});

it('validates setting values', function () {
    actingAsAdmin();

    $this->patchJson(route('admin.settings.update'), [
        'support' => ['phone' => '12345', 'email' => 'not-an-email'],
        'requests' => ['max_attachments' => 50],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['support.phone', 'support.email', 'requests.max_attachments']);
});

it('applies the new attachment limit to customer requests immediately', function () {
    actingAsAdmin();
    expect($this->getJson(route('catalog.settings.index'))->json('data')['requests.max_attachments'])->toBe(5);

    $this->patchJson(route('admin.settings.update'), ['requests' => ['max_attachments' => 2]])->assertOk();

    expect($this->getJson(route('catalog.settings.index'))->json('data')['requests.max_attachments'])->toBe(2)
        ->and(app(SettingService::class)->get('requests.max_attachments'))->toBe(2);
});

it('exposes public settings without authentication', function () {
    $this->getJson(route('catalog.settings.index'))
        ->assertOk()
        ->assertJsonStructure(['data' => ['support.phone', 'support.whatsapp', 'support.email', 'requests.max_attachments']])
        ->assertJsonPath('data.currency.code', 'SYP')
        ->assertJsonPath('data.currency.name', 'ليرة سورية جديدة');
});
