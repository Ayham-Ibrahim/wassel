<?php

use App\Models\Admin;
use App\Models\User;

it('returns a dashboard token for valid credentials', function () {
    $admin = Admin::factory()->create(['email' => 'admin@munaqasa.test']);

    $this->postJson('/api/admin/auth/login', ['email' => 'admin@munaqasa.test', 'password' => 'password'])
        ->assertOk()
        ->assertJsonPath('data.admin.id', $admin->id)
        ->assertJsonMissingPath('data.admin.password');

    expect($admin->tokens()->sole()->abilities)->toBe(['admin'])
        ->and($admin->fresh()->last_login_at)->not->toBeNull();
});

it('returns 401 for a wrong password', function () {
    Admin::factory()->create(['email' => 'admin@munaqasa.test']);

    $this->postJson('/api/admin/auth/login', ['email' => 'admin@munaqasa.test', 'password' => 'wrong-password'])
        ->assertUnauthorized()
        ->assertJsonPath('errors.code', 'invalid_credentials');
});

it('returns 403 for a deactivated admin', function () {
    Admin::factory()->inactive()->create(['email' => 'admin@munaqasa.test']);

    $this->postJson('/api/admin/auth/login', ['email' => 'admin@munaqasa.test', 'password' => 'password'])
        ->assertForbidden();
});

it('returns 429 after five failed attempts per minute', function () {
    Admin::factory()->create(['email' => 'admin@munaqasa.test']);

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/admin/auth/login', ['email' => 'admin@munaqasa.test', 'password' => 'wrong-password'])
            ->assertUnauthorized();
    }

    $this->postJson('/api/admin/auth/login', ['email' => 'admin@munaqasa.test', 'password' => 'password'])
        ->assertTooManyRequests();
});

it('forbids a customer token on the admin endpoints with 403', function () {
    $token = User::factory()->customer()->create()->createToken('customer-app', ['customer'])->plainTextToken;

    $this->withToken($token)->getJson('/api/admin/auth/profile')->assertForbidden();
});

it('returns 403 to a deactivated admin who still holds a token', function () {
    $admin = Admin::factory()->create();
    $token = $admin->createToken('admin-dashboard', ['admin'])->plainTextToken;
    $admin->update(['is_active' => false]);

    $this->withToken($token)->getJson('/api/admin/auth/profile')->assertForbidden();
});

it('revokes the token on logout', function () {
    $admin = Admin::factory()->create();
    $token = $admin->createToken('admin-dashboard', ['admin'])->plainTextToken;

    $this->withToken($token)->postJson('/api/admin/auth/logout')->assertOk();

    expect($admin->tokens()->count())->toBe(0);
});
