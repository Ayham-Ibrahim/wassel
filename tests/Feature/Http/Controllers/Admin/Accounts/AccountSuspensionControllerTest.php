<?php

use App\Enums\UserStatus;
use App\Models\AdminAuditLog;
use App\Models\User;

it('suspends an account, records the reason and revokes its tokens', function (User $user) {
    $user->createToken('device', [$user->account_type->value]);
    $admin = actingAsAdmin();

    $this->postJson(route('admin.users.suspend', $user), ['reason' => 'مخالفة الشروط'])
        ->assertOk()
        ->assertJsonPath('data.status', UserStatus::Suspended->value)
        ->assertJsonPath('data.suspension_reason', 'مخالفة الشروط');

    expect($user->refresh())
        ->status->toBe(UserStatus::Suspended)
        ->suspended_at->not->toBeNull()
        ->and($user->tokens()->count())->toBe(0)
        ->and(AdminAuditLog::sole())
        ->admin_id->toBe($admin->id)
        ->action->toBe('user.suspended');
})->with([
    'customer' => fn () => User::factory()->customer()->create(),
    'merchant' => fn () => User::factory()->merchant()->create(),
]);

it('requires a reason to suspend', function () {
    actingAsAdmin();
    $user = User::factory()->customer()->create();

    $this->postJson(route('admin.users.suspend', $user), [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('reason');
});

it('refuses to suspend an account twice', function () {
    actingAsAdmin();
    $user = User::factory()->customer()->suspended()->create();

    $this->postJson(route('admin.users.suspend', $user), ['reason' => 'مرة أخرى'])
        ->assertConflict()
        ->assertJsonPath('errors.code', 'already_suspended');
});

it('blocks a suspended account from the apps', function () {
    $user = User::factory()->customer()->suspended()->create();
    actingAsCustomer($user);

    $this->getJson(route('customer.requests.index'))->assertForbidden();
});

it('reactivates a suspended account', function () {
    actingAsAdmin();
    $user = User::factory()->merchant()->suspended()->create();

    $this->deleteJson(route('admin.users.activate', $user))
        ->assertOk()
        ->assertJsonPath('data.status', UserStatus::Active->value);

    expect($user->refresh())
        ->status->toBe(UserStatus::Active)
        ->suspension_reason->toBeNull()
        ->and(AdminAuditLog::sole()->action)->toBe('user.activated');
});

it('refuses to activate an active account', function () {
    actingAsAdmin();

    $this->deleteJson(route('admin.users.activate', User::factory()->customer()->create()))
        ->assertConflict()
        ->assertJsonPath('errors.code', 'already_active');
});
