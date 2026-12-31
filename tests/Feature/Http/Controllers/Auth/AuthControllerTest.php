<?php

use App\Enums\AccountType;
use App\Models\Admin;
use App\Models\DeviceToken;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

const CUSTOMER_PHONE = '+963912345678';

/**
 * Register a customer and confirm the code, returning the issued access token.
 */
function registerAndConfirm(FakeOtpSender $sender, string $accountType = 'customer', string $phone = CUSTOMER_PHONE): string
{
    test()->postJson('/api/auth/register', [
        'account_type' => $accountType,
        'phone' => $phone,
        'name' => 'أحمد محمد',
        'accept_terms' => true,
    ])->assertCreated();

    return test()->postJson('/api/auth/confirm-registration', [
        'account_type' => $accountType,
        'phone' => $phone,
        'otp_code' => $sender->lastCodeFor($phone),
    ])->assertOk()->json('data.access_token');
}

describe('register', function () {
    it('creates an unverified account and sends a registration code', function () {
        $sender = fakeOtpSender();

        $this->postJson('/api/auth/register', [
            'account_type' => 'customer',
            'phone' => '0912345678',
            'name' => 'أحمد محمد',
            'accept_terms' => true,
        ])
            ->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.otp_required', true);

        $user = User::sole();

        expect($user->phone)->toBe(CUSTOMER_PHONE)
            ->and($user->account_type)->toBe(AccountType::Customer)
            ->and($user->phone_verified_at)->toBeNull()
            ->and($user->terms_accepted_at)->not->toBeNull()
            ->and($sender->lastCodeFor(CUSTOMER_PHONE))->toHaveLength(4);
    });

    it('normalizes every common Syrian phone format to E.164', function (string $input) {
        fakeOtpSender();

        $this->postJson('/api/auth/register', [
            'account_type' => 'customer',
            'phone' => $input,
            'name' => 'أحمد محمد',
            'accept_terms' => true,
        ])->assertCreated();

        expect(User::sole()->phone)->toBe(CUSTOMER_PHONE);
    })->with(['0912345678', '963912345678', '00963912345678', '+963 912 345 678', '912345678']);

    it('rejects a non-Syrian mobile number with 422', function () {
        fakeOtpSender();

        $this->postJson('/api/auth/register', [
            'account_type' => 'customer',
            'phone' => '+44 7700 900123',
            'name' => 'أحمد محمد',
            'accept_terms' => true,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('status', 'error')
            ->assertJsonValidationErrors('phone');
    });

    it('requires accepting the terms with 422', function () {
        fakeOtpSender();

        $this->postJson('/api/auth/register', [
            'account_type' => 'customer',
            'phone' => CUSTOMER_PHONE,
            'name' => 'أحمد محمد',
        ])->assertJsonValidationErrors('accept_terms');
    });

    it('returns 409 when the phone is already verified for that account type', function () {
        fakeOtpSender();
        User::factory()->customer()->create(['phone' => CUSTOMER_PHONE]);

        $this->postJson('/api/auth/register', [
            'account_type' => 'customer',
            'phone' => CUSTOMER_PHONE,
            'name' => 'أحمد محمد',
            'accept_terms' => true,
        ])
            ->assertStatus(409)
            ->assertJsonPath('errors.code', 'phone_already_registered');
    });

    it('lets a customer phone number register a separate merchant account', function () {
        fakeOtpSender();
        User::factory()->customer()->create(['phone' => CUSTOMER_PHONE]);

        $this->postJson('/api/auth/register', [
            'account_type' => 'merchant',
            'phone' => CUSTOMER_PHONE,
            'name' => 'متجر النور',
            'accept_terms' => true,
        ])->assertCreated();

        expect(User::merchants()->where('phone', CUSTOMER_PHONE)->exists())->toBeTrue();
    });

    it('returns 429 when a new code is requested before the cooldown ends', function () {
        fakeOtpSender();
        $payload = ['account_type' => 'customer', 'phone' => CUSTOMER_PHONE, 'name' => 'أحمد محمد', 'accept_terms' => true];

        $this->postJson('/api/auth/register', $payload)->assertCreated();

        $this->postJson('/api/auth/register', $payload)
            ->assertTooManyRequests()
            ->assertJsonPath('errors.code', 'otp_cooldown');
    });

    it('restores a deleted account that registers again', function () {
        fakeOtpSender();
        $deleted = User::factory()->customer()->create(['phone' => CUSTOMER_PHONE]);
        $deleted->delete();

        $this->postJson('/api/auth/register', [
            'account_type' => 'customer',
            'phone' => CUSTOMER_PHONE,
            'name' => 'اسم جديد',
            'accept_terms' => true,
        ])->assertCreated();

        $restored = User::sole();

        expect($restored->id)->toBe($deleted->id)
            ->and($restored->name)->toBe('اسم جديد')
            ->and($restored->phone_verified_at)->toBeNull();
    });

    it('does not keep the account when the code cannot be delivered', function () {
        fakeOtpSender(delivers: false);

        $this->postJson('/api/auth/register', [
            'account_type' => 'customer',
            'phone' => CUSTOMER_PHONE,
            'name' => 'أحمد محمد',
            'accept_terms' => true,
        ])
            ->assertStatus(503)
            ->assertJsonPath('errors.code', 'otp_delivery_failed');

        expect(User::count())->toBe(0)->and(OtpCode::count())->toBe(0);
    });
});

describe('otp code exposure for testing servers', function () {
    it('hides the code from the response by default', function () {
        fakeOtpSender();

        $this->postJson('/api/auth/register', [
            'account_type' => 'customer',
            'phone' => CUSTOMER_PHONE,
            'name' => 'أحمد محمد',
            'accept_terms' => true,
        ])
            ->assertCreated()
            ->assertJsonMissingPath('data.debug_otp_code');
    });

    it('returns a working code in the response when exposure is enabled', function () {
        $sender = fakeOtpSender();
        config(['munaqasa.otp.expose_code' => true]);

        $debugCode = $this->postJson('/api/auth/register', [
            'account_type' => 'customer',
            'phone' => CUSTOMER_PHONE,
            'name' => 'أحمد محمد',
            'accept_terms' => true,
        ])->assertCreated()->json('data.debug_otp_code');

        expect($debugCode)->toBe($sender->lastCodeFor(CUSTOMER_PHONE));

        $this->postJson('/api/auth/confirm-registration', [
            'account_type' => 'customer',
            'phone' => CUSTOMER_PHONE,
            'otp_code' => $debugCode,
        ])->assertOk();
    });
});

describe('confirm registration', function () {
    it('verifies the phone and returns a token scoped to the account type', function () {
        $sender = fakeOtpSender();

        $token = registerAndConfirm($sender, 'merchant');

        $user = User::sole();

        expect($user->phone_verified_at)->not->toBeNull()
            ->and($user->tokens()->sole()->abilities)->toBe(['merchant']);

        $this->withToken($token)->getJson('/api/auth/profile')
            ->assertOk()
            ->assertJsonPath('data.account_type', 'merchant')
            ->assertJsonPath('data.is_phone_verified', true);
    });

    it('never stores the code in plain text', function () {
        $sender = fakeOtpSender();

        $this->postJson('/api/auth/register', [
            'account_type' => 'customer', 'phone' => CUSTOMER_PHONE, 'name' => 'أحمد محمد', 'accept_terms' => true,
        ]);

        expect(OtpCode::sole()->code_hash)->not->toContain($sender->lastCodeFor(CUSTOMER_PHONE));
    });

    it('counts wrong codes and returns 422 with the remaining attempts', function () {
        $sender = fakeOtpSender();
        $this->postJson('/api/auth/register', [
            'account_type' => 'customer', 'phone' => CUSTOMER_PHONE, 'name' => 'أحمد محمد', 'accept_terms' => true,
        ]);
        $wrongCode = $sender->lastCodeFor(CUSTOMER_PHONE) === '1111' ? '2222' : '1111';

        $this->postJson('/api/auth/confirm-registration', [
            'account_type' => 'customer', 'phone' => CUSTOMER_PHONE, 'otp_code' => $wrongCode,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.code', 'otp_invalid')
            ->assertJsonPath('errors.remaining_attempts', config('munaqasa.otp.max_attempts') - 1);

        expect(OtpCode::sole()->attempts)->toBe(1);
    });

    it('rejects a code that is not made of digits with 422', function () {
        fakeOtpSender();

        $this->postJson('/api/auth/confirm-registration', [
            'account_type' => 'customer', 'phone' => CUSTOMER_PHONE, 'otp_code' => 'abcd',
        ])->assertJsonValidationErrors('otp_code');
    });

    it('locks the code with 429 after the maximum number of wrong attempts', function () {
        $sender = fakeOtpSender();
        config(['munaqasa.otp.max_attempts' => 2]);
        $this->postJson('/api/auth/register', [
            'account_type' => 'customer', 'phone' => CUSTOMER_PHONE, 'name' => 'أحمد محمد', 'accept_terms' => true,
        ]);
        $correctCode = $sender->lastCodeFor(CUSTOMER_PHONE);
        $wrongCode = $correctCode === '1111' ? '2222' : '1111';

        foreach (range(1, 2) as $attempt) {
            $this->postJson('/api/auth/confirm-registration', [
                'account_type' => 'customer', 'phone' => CUSTOMER_PHONE, 'otp_code' => $wrongCode,
            ])->assertUnprocessable();
        }

        $this->postJson('/api/auth/confirm-registration', [
            'account_type' => 'customer', 'phone' => CUSTOMER_PHONE, 'otp_code' => $correctCode,
        ])
            ->assertTooManyRequests()
            ->assertJsonPath('errors.code', 'otp_attempts_exceeded');

        expect(User::sole()->phone_verified_at)->toBeNull();
    });

    it('rejects an expired code with 422', function () {
        $sender = fakeOtpSender();
        $this->postJson('/api/auth/register', [
            'account_type' => 'customer', 'phone' => CUSTOMER_PHONE, 'name' => 'أحمد محمد', 'accept_terms' => true,
        ]);

        $this->travel(config('munaqasa.otp.ttl_minutes') + 1)->minutes();

        $this->postJson('/api/auth/confirm-registration', [
            'account_type' => 'customer', 'phone' => CUSTOMER_PHONE, 'otp_code' => $sender->lastCodeFor(CUSTOMER_PHONE),
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.code', 'otp_expired');
    });

    it('does not accept the same code twice', function () {
        $sender = fakeOtpSender();
        registerAndConfirm($sender);
        User::sole()->forceFill(['phone_verified_at' => null])->save();

        $this->postJson('/api/auth/confirm-registration', [
            'account_type' => 'customer', 'phone' => CUSTOMER_PHONE, 'otp_code' => $sender->lastCodeFor(CUSTOMER_PHONE),
        ])->assertUnprocessable();
    });
});

describe('login', function () {
    it('sends a login code to an existing account', function () {
        $sender = fakeOtpSender();
        User::factory()->customer()->create(['phone' => CUSTOMER_PHONE]);

        $this->postJson('/api/auth/login', ['account_type' => 'customer', 'phone' => '0912345678'])
            ->assertOk()
            ->assertJsonPath('data.otp_required', true);

        expect($sender->lastCodeFor(CUSTOMER_PHONE))->not->toBeNull();
    });

    it('returns 404 for a phone that has no account of that type', function () {
        $sender = fakeOtpSender();
        User::factory()->merchant()->create(['phone' => CUSTOMER_PHONE]);

        $this->postJson('/api/auth/login', ['account_type' => 'customer', 'phone' => CUSTOMER_PHONE])
            ->assertNotFound()
            ->assertJsonPath('errors.code', 'account_not_found');

        expect($sender->sent)->toBeEmpty();
    });

    it('returns 403 without sending a code to a suspended account', function () {
        $sender = fakeOtpSender();
        User::factory()->customer()->suspended()->create(['phone' => CUSTOMER_PHONE]);

        $this->postJson('/api/auth/login', ['account_type' => 'customer', 'phone' => CUSTOMER_PHONE])
            ->assertForbidden()
            ->assertJsonPath('errors.code', 'account_suspended');

        expect($sender->sent)->toBeEmpty();
    });

    it('returns 429 after five attempts per minute for the same phone', function () {
        fakeOtpSender();

        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/auth/login', ['account_type' => 'customer', 'phone' => CUSTOMER_PHONE])->assertNotFound();
        }

        $this->postJson('/api/auth/login', ['account_type' => 'customer', 'phone' => CUSTOMER_PHONE])
            ->assertTooManyRequests()
            ->assertJsonPath('errors.code', 'too_many_requests');
    });
});

describe('confirm login', function () {
    it('signs the user in and registers the push token', function () {
        $sender = fakeOtpSender();
        $user = User::factory()->customer()->create(['phone' => CUSTOMER_PHONE]);
        $this->postJson('/api/auth/login', ['account_type' => 'customer', 'phone' => CUSTOMER_PHONE]);

        $this->postJson('/api/auth/confirm-login', [
            'account_type' => 'customer',
            'phone' => CUSTOMER_PHONE,
            'otp_code' => $sender->lastCodeFor(CUSTOMER_PHONE),
            'fcm_token' => 'fcm-token-123',
            'platform' => 'android',
        ])
            ->assertOk()
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonStructure(['data' => ['access_token', 'token_type']]);

        expect(DeviceToken::sole()->user_id)->toBe($user->id)
            ->and($user->fresh()->last_login_at)->not->toBeNull();
    });

    it('requires the platform when a push token is sent', function () {
        fakeOtpSender();

        $this->postJson('/api/auth/confirm-login', [
            'account_type' => 'customer', 'phone' => CUSTOMER_PHONE, 'otp_code' => '1234', 'fcm_token' => 'fcm-token-123',
        ])->assertJsonValidationErrors('platform');
    });

    it('verifies the phone of an account that never confirmed its registration', function () {
        $sender = fakeOtpSender();
        User::factory()->customer()->unverified()->create(['phone' => CUSTOMER_PHONE]);
        $this->postJson('/api/auth/login', ['account_type' => 'customer', 'phone' => CUSTOMER_PHONE]);

        $this->postJson('/api/auth/confirm-login', [
            'account_type' => 'customer', 'phone' => CUSTOMER_PHONE, 'otp_code' => $sender->lastCodeFor(CUSTOMER_PHONE),
        ])->assertOk();

        expect(User::sole()->phone_verified_at)->not->toBeNull();
    });

    it('does not accept a registration code as a login code', function () {
        $sender = fakeOtpSender();
        $this->postJson('/api/auth/register', [
            'account_type' => 'customer', 'phone' => CUSTOMER_PHONE, 'name' => 'أحمد محمد', 'accept_terms' => true,
        ]);

        $this->postJson('/api/auth/confirm-login', [
            'account_type' => 'customer', 'phone' => CUSTOMER_PHONE, 'otp_code' => $sender->lastCodeFor(CUSTOMER_PHONE),
        ])->assertUnprocessable();
    });
});

describe('resend otp', function () {
    it('sends a new code once the cooldown has passed', function () {
        $sender = fakeOtpSender();
        $this->postJson('/api/auth/register', [
            'account_type' => 'customer', 'phone' => CUSTOMER_PHONE, 'name' => 'أحمد محمد', 'accept_terms' => true,
        ]);

        $this->travel(config('munaqasa.otp.resend_cooldown_seconds') + 1)->seconds();

        $this->postJson('/api/auth/resend-otp', ['account_type' => 'customer', 'phone' => CUSTOMER_PHONE, 'purpose' => 'register'])
            ->assertOk();

        expect($sender->sent)->toHaveCount(2)->and(OtpCode::count())->toBe(1);
    });

    it('returns 409 when asking for a registration code on a verified account', function () {
        fakeOtpSender();
        User::factory()->customer()->create(['phone' => CUSTOMER_PHONE]);

        $this->postJson('/api/auth/resend-otp', ['account_type' => 'customer', 'phone' => CUSTOMER_PHONE, 'purpose' => 'register'])
            ->assertStatus(409)
            ->assertJsonPath('errors.code', 'already_verified');
    });
});

describe('authenticated session', function () {
    it('returns 401 with the error envelope when no token is sent', function () {
        $this->getJson('/api/auth/profile')
            ->assertUnauthorized()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('errors.code', 'unauthenticated');
    });

    it('returns 403 to a suspended user who still holds a token', function () {
        $user = User::factory()->customer()->create();
        $token = $user->createToken('customer-app', ['customer'])->plainTextToken;
        $user->forceFill(['status' => 'suspended'])->save();

        $this->withToken($token)->getJson('/api/auth/profile')
            ->assertForbidden()
            ->assertJsonPath('errors.code', 'account_suspended');
    });

    it('forbids an admin token on the app endpoints with 403', function () {
        $token = Admin::factory()->create()->createToken('admin-dashboard', ['admin'])->plainTextToken;

        $this->withToken($token)->getJson('/api/auth/profile')->assertForbidden();
    });

    it('revokes the token and forgets the device on logout', function () {
        $user = User::factory()->customer()->create();
        $user->deviceTokens()->create(['token' => 'fcm-token-123', 'platform' => 'ios']);
        $token = $user->createToken('customer-app', ['customer'])->plainTextToken;

        $this->withToken($token)->postJson('/api/auth/logout', ['fcm_token' => 'fcm-token-123'])->assertOk();

        expect($user->tokens()->count())->toBe(0)->and(DeviceToken::count())->toBe(0);
    });

    it('updates the name and replaces the avatar', function () {
        Storage::fake('public');
        $user = User::factory()->customer()->create(['avatar_path' => 'avatars/old.jpg']);
        Storage::disk('public')->put('avatars/old.jpg', 'old');
        $token = $user->createToken('customer-app', ['customer'])->plainTextToken;

        $this->withToken($token)->patchJson('/api/auth/profile', [
            'name' => 'سامر علي',
            'avatar' => UploadedFile::fake()->image('avatar.png'),
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'سامر علي');

        $user->refresh();

        Storage::disk('public')->assertMissing('avatars/old.jpg');
        Storage::disk('public')->assertExists($user->avatar_path);
    });

    it('rejects a non-image avatar with 422', function () {
        $user = User::factory()->customer()->create();
        $token = $user->createToken('customer-app', ['customer'])->plainTextToken;

        $this->withToken($token)->patchJson('/api/auth/profile', [
            'avatar' => UploadedFile::fake()->create('avatar.php', 10, 'application/x-php'),
        ])->assertJsonValidationErrors('avatar');
    });

    it('soft deletes the account and revokes every token', function () {
        $user = User::factory()->customer()->create();
        $token = $user->createToken('customer-app', ['customer'])->plainTextToken;
        $user->createToken('customer-app', ['customer']);

        $this->withToken($token)->deleteJson('/api/auth/account')->assertOk();

        $this->assertSoftDeleted($user);
        expect($user->tokens()->count())->toBe(0);
    });
});
