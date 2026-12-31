<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Services\Settings\SettingService;
use Illuminate\Http\JsonResponse;

/**
 * Public platform settings for the apps, such as the support contact details and the platform currency.
 */
class SettingController extends Controller
{
    public function index(SettingService $settingService): JsonResponse
    {
        return $this->success([
            ...$settingService->publicSettings(),
            'currency' => config('munaqasa.currency'),
        ], 'تم جلب الإعدادات بنجاح');
    }
}
