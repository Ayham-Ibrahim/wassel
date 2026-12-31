<?php

namespace App\Providers;

use App\Models\Admin;
use App\Models\Area;
use App\Models\Category;
use App\Models\CategoryField;
use App\Models\City;
use App\Models\MerchantProfile;
use App\Models\OfferDurationOption;
use App\Models\ServiceRequest;
use App\Models\ServiceType;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\Auth\OtpSenders\LogOtpSender;
use App\Services\Auth\OtpSenders\OtpSender;
use App\Services\Auth\OtpSenders\SmsOtpSender;
use App\Services\Auth\OtpSenders\TelegramOtpSender;
use App\Services\Auth\OtpSenders\WhatsAppOtpSender;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(OtpSender::class, fn ($app) => $app->make(match (config('munaqasa.otp.channel')) {
            'telegram' => TelegramOtpSender::class,
            'sms' => SmsOtpSender::class,
            'whatsapp' => WhatsAppOtpSender::class,
            default => LogOtpSender::class,
        }));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        Relation::enforceMorphMap([
            'user' => User::class,
            'admin' => Admin::class,
            'merchant_profile' => MerchantProfile::class,
            'service_request' => ServiceRequest::class,
            'category' => Category::class,
            'service_type' => ServiceType::class,
            'category_field' => CategoryField::class,
            'city' => City::class,
            'area' => Area::class,
            'offer_duration_option' => OfferDurationOption::class,
            'system_setting' => SystemSetting::class,
        ]);

        $this->configureRateLimiting();
    }

    /**
     * OTP endpoints are limited per phone number and per IP address, so one number cannot be
     * flooded with codes and one client cannot cycle through many numbers.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('otp', fn (Request $request) => [
            Limit::perMinute(5)->by('otp-phone:'.$request->input('phone').'|'.$request->ip()),
            Limit::perMinute(20)->by('otp-ip:'.$request->ip()),
        ]);

        RateLimiter::for('admin-login', fn (Request $request) => Limit::perMinute(5)
            ->by('admin-login:'.mb_strtolower((string) $request->input('email')).'|'.$request->ip()));
    }
}
