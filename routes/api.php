<?php

use App\Http\Controllers\Admin\Accounts\AccountSuspensionController as AdminAccountSuspensionController;
use App\Http\Controllers\Admin\Accounts\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\Accounts\MerchantController as AdminMerchantController;
use App\Http\Controllers\Admin\Auth\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\Catalog\AreaController as AdminAreaController;
use App\Http\Controllers\Admin\Catalog\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\Catalog\CategoryFieldController as AdminCategoryFieldController;
use App\Http\Controllers\Admin\Catalog\CityController as AdminCityController;
use App\Http\Controllers\Admin\Catalog\OfferDurationOptionController as AdminOfferDurationOptionController;
use App\Http\Controllers\Admin\Catalog\ServiceTypeController as AdminServiceTypeController;
use App\Http\Controllers\Admin\ServiceRequests\CancelledServiceRequestController as AdminCancelledServiceRequestController;
use App\Http\Controllers\Admin\ServiceRequests\HiddenServiceRequestController as AdminHiddenServiceRequestController;
use App\Http\Controllers\Admin\ServiceRequests\ServiceRequestController as AdminServiceRequestController;
use App\Http\Controllers\Admin\Settings\SettingController as AdminSettingController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Catalog\CatalogSearchController;
use App\Http\Controllers\Catalog\CategoryController;
use App\Http\Controllers\Catalog\CategoryFieldController;
use App\Http\Controllers\Catalog\CategoryServiceTypeController;
use App\Http\Controllers\Catalog\CityAreaController;
use App\Http\Controllers\Catalog\CityController;
use App\Http\Controllers\Catalog\OfferDurationOptionController;
use App\Http\Controllers\Catalog\SettingController;
use App\Http\Controllers\Customer\ServiceRequestController as CustomerServiceRequestController;
use App\Http\Controllers\Merchant\ProfileController as MerchantProfileController;
use App\Http\Controllers\Merchant\ServiceRequestController as MerchantServiceRequestController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Customer & merchant apps: authentication
|--------------------------------------------------------------------------
*/

Route::prefix('auth')->name('auth.')->group(function () {
    Route::middleware('throttle:otp')->group(function () {
        Route::post('register', [AuthController::class, 'register'])->name('register');
        Route::post('confirm-registration', [AuthController::class, 'confirmRegistration'])->name('confirm-registration');
        Route::post('login', [AuthController::class, 'login'])->name('login');
        Route::post('confirm-login', [AuthController::class, 'confirmLogin'])->name('confirm-login');
        Route::post('resend-otp', [AuthController::class, 'resendOtp'])->name('resend-otp');
    });

    Route::middleware(['auth:sanctum', 'ability:customer,merchant', 'active.account'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('profile', [AuthController::class, 'profile'])->name('profile');
        Route::patch('profile', [AuthController::class, 'updateProfile'])->name('profile.update');
        Route::delete('account', [AuthController::class, 'deleteAccount'])->name('account.destroy');
    });
});

/*
|--------------------------------------------------------------------------
| Customer & merchant apps: public catalog (no login required)
|--------------------------------------------------------------------------
*/

Route::middleware('throttle:60,1')->name('catalog.')->group(function () {
    Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('categories/{category}/service-types', [CategoryServiceTypeController::class, 'index'])->whereNumber('category')->name('categories.service-types.index');
    Route::get('categories/{category}/fields', [CategoryFieldController::class, 'index'])->whereNumber('category')->name('categories.fields.index');
    Route::get('cities', [CityController::class, 'index'])->name('cities.index');
    Route::get('cities/{city}/areas', [CityAreaController::class, 'index'])->whereNumber('city')->name('cities.areas.index');
    Route::get('offer-duration-options', [OfferDurationOptionController::class, 'index'])->name('offer-duration-options.index');
    Route::get('catalog/search', CatalogSearchController::class)->name('search');
    Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
});

/*
|--------------------------------------------------------------------------
| Customer app
|--------------------------------------------------------------------------
*/

Route::prefix('customer')->name('customer.')->middleware(['auth:sanctum', 'abilities:customer', 'active.account'])->group(function () {
    Route::get('requests', [CustomerServiceRequestController::class, 'index'])->name('requests.index');
    Route::post('requests', [CustomerServiceRequestController::class, 'store'])->middleware('throttle:10,1')->name('requests.store');
    Route::get('requests/{serviceRequest}', [CustomerServiceRequestController::class, 'show'])->whereNumber('serviceRequest')->name('requests.show');
});

/*
|--------------------------------------------------------------------------
| Merchant app
|--------------------------------------------------------------------------
*/

Route::prefix('merchant')->name('merchant.')->middleware(['auth:sanctum', 'abilities:merchant', 'active.account'])->group(function () {
    Route::get('profile', [MerchantProfileController::class, 'show'])->name('profile.show');
    Route::put('profile', [MerchantProfileController::class, 'update'])->name('profile.update');

    Route::get('requests', [MerchantServiceRequestController::class, 'index'])->name('requests.index');
    Route::get('requests/{serviceRequest}', [MerchantServiceRequestController::class, 'show'])->whereNumber('serviceRequest')->name('requests.show');
});

/*
|--------------------------------------------------------------------------
| Admin dashboard: authentication
|--------------------------------------------------------------------------
*/

Route::prefix('admin/auth')->name('admin.auth.')->group(function () {
    Route::post('login', [AdminAuthController::class, 'login'])->middleware('throttle:admin-login')->name('login');

    Route::middleware(['auth:sanctum', 'abilities:admin', 'active.account'])->group(function () {
        Route::post('logout', [AdminAuthController::class, 'logout'])->name('logout');
        Route::get('profile', [AdminAuthController::class, 'profile'])->name('profile');
    });
});

/*
|--------------------------------------------------------------------------
| Admin dashboard: management
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->middleware(['auth:sanctum', 'abilities:admin', 'active.account'])->group(function () {
    Route::apiResource('categories', AdminCategoryController::class);
    Route::apiResource('service-types', AdminServiceTypeController::class);
    Route::apiResource('category-fields', AdminCategoryFieldController::class);
    Route::apiResource('cities', AdminCityController::class);
    Route::apiResource('areas', AdminAreaController::class);
    Route::apiResource('offer-duration-options', AdminOfferDurationOptionController::class);

    Route::get('requests', [AdminServiceRequestController::class, 'index'])->name('requests.index');
    Route::get('requests/{serviceRequest}', [AdminServiceRequestController::class, 'show'])->name('requests.show');
    Route::post('requests/{serviceRequest}/hide', [AdminHiddenServiceRequestController::class, 'store'])->name('requests.hide');
    Route::delete('requests/{serviceRequest}/hide', [AdminHiddenServiceRequestController::class, 'destroy'])->name('requests.unhide');
    Route::post('requests/{serviceRequest}/cancel', [AdminCancelledServiceRequestController::class, 'store'])->name('requests.cancel');

    Route::apiResource('customers', AdminCustomerController::class)->only(['index', 'show', 'update'])->whereNumber('customer');
    Route::apiResource('merchants', AdminMerchantController::class)->only(['index', 'show', 'update'])->whereNumber('merchant');
    Route::post('users/{user}/suspension', [AdminAccountSuspensionController::class, 'store'])->name('users.suspend');
    Route::delete('users/{user}/suspension', [AdminAccountSuspensionController::class, 'destroy'])->name('users.activate');

    Route::get('settings', [AdminSettingController::class, 'index'])->name('settings.index');
    Route::patch('settings', [AdminSettingController::class, 'update'])->name('settings.update');
});
