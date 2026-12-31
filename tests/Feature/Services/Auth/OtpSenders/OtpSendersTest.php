<?php

use App\Enums\OtpPurpose;
use App\Services\Auth\OtpSenders\LogOtpSender;
use App\Services\Auth\OtpSenders\OtpSender;
use App\Services\Auth\OtpSenders\SmsOtpSender;
use App\Services\Auth\OtpSenders\TelegramOtpSender;
use App\Services\Auth\OtpSenders\WhatsAppOtpSender;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

it('resolves the sender for the configured channel', function (string $channel, string $expected) {
    config(['munaqasa.otp.channel' => $channel]);

    expect(app(OtpSender::class))->toBeInstanceOf($expected);
})->with([
    ['log', LogOtpSender::class],
    ['telegram', TelegramOtpSender::class],
    ['sms', SmsOtpSender::class],
    ['whatsapp', WhatsAppOtpSender::class],
]);

it('sends the code through the MsgPlus template without the plus sign', function () {
    config([
        'hypermsg.msgplus_api_key' => 'key',
        'hypermsg.msgplus_base_url' => 'https://sms.test/api/',
        'hypermsg.msgplus_sender_id' => 'Munaqasa',
        'hypermsg.msgplus_template_id' => 'otp-template',
    ]);
    Http::fake(['sms.test/*' => Http::response(['success' => true])]);

    expect((new SmsOtpSender)->send('+963912345678', '4321', OtpPurpose::Login))->toBeTrue();

    Http::assertSent(fn (Request $request) => $request->url() === 'https://sms.test/api/send'
        && $request->hasHeader('Authorization', 'Bearer key')
        && $request['numbers'] === ['963912345678']
        && $request['vars'] === ['P1' => '4321']);
});

it('reports failure when the SMS provider rejects the message', function () {
    config([
        'hypermsg.msgplus_api_key' => 'key',
        'hypermsg.msgplus_base_url' => 'https://sms.test/api',
        'hypermsg.msgplus_sender_id' => 'Munaqasa',
        'hypermsg.msgplus_template_id' => 'otp-template',
    ]);
    Http::fake(['sms.test/*' => Http::response(['success' => false], 400)]);

    expect((new SmsOtpSender)->send('+963912345678', '4321', OtpPurpose::Login))->toBeFalse();
});

it('reports failure without calling out when a channel is not configured', function (string $sender) {
    Http::fake();

    expect(app($sender)->send('+963912345678', '4321', OtpPurpose::Register))->toBeFalse();

    Http::assertNothingSent();
})->with([TelegramOtpSender::class, SmsOtpSender::class, WhatsAppOtpSender::class]);

it('posts the phone and code to the Telegram group', function () {
    config(['hypermsg.bot_token' => 'bot-token', 'hypermsg.chat_id' => '-100123']);
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);

    expect((new TelegramOtpSender)->send('+963912345678', '4321', OtpPurpose::Register))->toBeTrue();

    Http::assertSent(fn (Request $request) => $request['chat_id'] === '-100123'
        && str_contains($request['text'], '+963912345678')
        && str_contains($request['text'], '4321'));
});

it('refuses to log codes in production', function () {
    app()->detectEnvironment(fn () => 'production');

    expect((new LogOtpSender)->send('+963912345678', '4321', OtpPurpose::Login))->toBeFalse();
});

it('logs codes in production when the testing server already exposes them in the response', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['munaqasa.otp.expose_code' => true]);

    expect((new LogOtpSender)->send('+963912345678', '4321', OtpPurpose::Login))->toBeTrue();
});
