<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Initial Super Admin
    |--------------------------------------------------------------------------
    |
    | Credentials used by the AdminSeeder to create the first super admin.
    | When no password is set, a random one is generated and printed once.
    |
    */

    'super_admin' => [
        'name' => env('SUPER_ADMIN_NAME', 'Super Admin'),
        'email' => env('SUPER_ADMIN_EMAIL', 'admin@munaqasa.test'),
        'password' => env('SUPER_ADMIN_PASSWORD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | One-Time Passwords
    |--------------------------------------------------------------------------
    |
    | "channel" selects how codes are delivered: log (local development only),
    | telegram (codes posted to a team group, for testing), sms or whatsapp.
    |
    | "expose_code" returns the generated code in the API response as
    | "debug_otp_code" so mobile developers can test without receiving an SMS.
    | Testing servers only: it must be false before the public launch.
    |
    */

    'otp' => [
        'channel' => env('OTP_CHANNEL', 'log'),
        'length' => (int) env('OTP_LENGTH', 4),
        'ttl_minutes' => (int) env('OTP_TTL_MINUTES', 4),
        'max_attempts' => (int) env('OTP_MAX_ATTEMPTS', 5),
        'resend_cooldown_seconds' => (int) env('OTP_RESEND_COOLDOWN_SECONDS', 60),
        'expose_code' => (bool) env('OTP_EXPOSE_CODE', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Platform currency
    |--------------------------------------------------------------------------
    |
    | The platform deals in one currency only: the new Syrian pound (decision v1.2).
    | Offers, fees, top-ups and prices are stored as plain amounts in this currency,
    | there is no currency column and no other currency is accepted anywhere.
    |
    */

    'currency' => [
        'code' => env('CURRENCY_CODE', 'SYP'),
        'name' => 'ليرة سورية جديدة',
        'symbol' => env('CURRENCY_SYMBOL', 'ل.س'),
    ],

];
