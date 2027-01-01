<?php

use App\Http\Controllers\Admin\Accounts\AccountSuspensionController as AdminAccountSuspensionController;
use App\Http\Controllers\Admin\Accounts\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\Accounts\MerchantController as AdminMerchantController;
use App\Http\Controllers\Admin\AttachmentDownloadController as AdminAttachmentDownloadController;
use App\Http\Controllers\Admin\Auth\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\Catalog\AreaController as AdminAreaController;
use App\Http\Controllers\Admin\Catalog\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\Catalog\CategoryFieldController as AdminCategoryFieldController;
use App\Http\Controllers\Admin\Catalog\CityController as AdminCityController;
use App\Http\Controllers\Admin\Catalog\OfferDurationOptionController as AdminOfferDurationOptionController;
use App\Http\Controllers\Admin\Catalog\ServiceTypeController as AdminServiceTypeController;
use App\Http\Controllers\Admin\Offers\OfferController as AdminOfferController;
use App\Http\Controllers\Admin\ServiceRequests\CancelledServiceRequestController as AdminCancelledServiceRequestController;
use App\Http\Controllers\Admin\ServiceRequests\HiddenServiceRequestController as AdminHiddenServiceRequestController;
use App\Http\Controllers\Admin\ServiceRequests\ServiceRequestController as AdminServiceRequestController;
use App\Http\Controllers\Admin\Settings\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\Verification\VerificationRequestController as AdminVerificationRequestController;
use App\Http\Controllers\Admin\Wallets\CategoryFeeController as AdminCategoryFeeController;
use App\Http\Controllers\Admin\Wallets\MerchantWalletController as AdminMerchantWalletController;
use App\Http\Controllers\Admin\Wallets\TopUpRequestController as AdminTopUpRequestController;
use App\Http\Controllers\Admin\Wallets\WalletTransactionController as AdminWalletTransactionController;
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
use App\Http\Controllers\Customer\ServiceRequestOfferController as CustomerServiceRequestOfferController;
use App\Http\Controllers\Merchant\OfferController as MerchantOfferController;
use App\Http\Controllers\Merchant\ProfileController as MerchantProfileController;
use App\Http\Controllers\Merchant\ServiceRequestController as MerchantServiceRequestController;
use App\Http\Controllers\Merchant\TopUpRequestController as MerchantTopUpRequestController;
use App\Http\Controllers\Merchant\VerificationController as MerchantVerificationController;
use App\Http\Controllers\Merchant\WalletController as MerchantWalletController;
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
    Route::post('requests', [CustomerServiceRequestController::class, 'store'])->middleware('throttle:10,1,service-requests')->name('requests.store');
    Route::get('requests/{serviceRequest}', [CustomerServiceRequestController::class, 'show'])->whereNumber('serviceRequest')->name('requests.show');

    Route::get('requests/{serviceRequest}/offers', [CustomerServiceRequestOfferController::class, 'index'])->whereNumber('serviceRequest')->name('requests.offers.index');
    Route::get('offers/{offer}', [CustomerServiceRequestOfferController::class, 'show'])->whereNumber('offer')->name('offers.show');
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
    Route::post('requests/{serviceRequest}/offers', [MerchantOfferController::class, 'store'])->whereNumber('serviceRequest')->middleware('throttle:20,1,offers')->name('requests.offers.store');

    Route::get('offers', [MerchantOfferController::class, 'index'])->name('offers.index');
    Route::get('offers/{offer}', [MerchantOfferController::class, 'show'])->whereNumber('offer')->name('offers.show');
    Route::patch('offers/{offer}', [MerchantOfferController::class, 'update'])->whereNumber('offer')->name('offers.update');
    Route::post('offers/{offer}/withdraw', [MerchantOfferController::class, 'withdraw'])->whereNumber('offer')->name('offers.withdraw');

    Route::get('wallet', [MerchantWalletController::class, 'show'])->name('wallet.show');
    Route::get('wallet/transactions', [MerchantWalletController::class, 'transactions'])->name('wallet.transactions');

    Route::get('top-ups', [MerchantTopUpRequestController::class, 'index'])->name('top-ups.index');
    Route::post('top-ups', [MerchantTopUpRequestController::class, 'store'])->middleware('throttle:5,1,top-ups')->name('top-ups.store');
    Route::get('top-ups/{topUp}', [MerchantTopUpRequestController::class, 'show'])->whereNumber('topUp')->name('top-ups.show');

    Route::get('verification', [MerchantVerificationController::class, 'show'])->name('verification.show');
    Route::post('verification', [MerchantVerificationController::class, 'store'])->middleware('throttle:5,1,verification')->name('verification.store');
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

    Route::get('offers', [AdminOfferController::class, 'index'])->name('offers.index');
    Route::get('offers/{offer}', [AdminOfferController::class, 'show'])->whereNumber('offer')->name('offers.show');

    Route::get('category-fees', [AdminCategoryFeeController::class, 'index'])->name('category-fees.index');
    Route::put('categories/{category}/fee', [AdminCategoryFeeController::class, 'update'])->name('categories.fee.update');
    Route::delete('categories/{category}/fee', [AdminCategoryFeeController::class, 'destroy'])->name('categories.fee.destroy');

    Route::get('merchants/{merchant}/wallet', [AdminMerchantWalletController::class, 'show'])->whereNumber('merchant')->name('merchants.wallet.show');
    Route::post('merchants/{merchant}/wallet/adjustments', [AdminMerchantWalletController::class, 'adjust'])->whereNumber('merchant')->name('merchants.wallet.adjust');
    Route::get('wallet-transactions', [AdminWalletTransactionController::class, 'index'])->name('wallet-transactions.index');

    Route::get('top-ups', [AdminTopUpRequestController::class, 'index'])->name('top-ups.index');
    Route::get('top-ups/{topUpRequest}', [AdminTopUpRequestController::class, 'show'])->name('top-ups.show');
    Route::post('top-ups/{topUpRequest}/approve', [AdminTopUpRequestController::class, 'approve'])->name('top-ups.approve');
    Route::post('top-ups/{topUpRequest}/reject', [AdminTopUpRequestController::class, 'reject'])->name('top-ups.reject');

    Route::get('verification-requests', [AdminVerificationRequestController::class, 'index'])->name('verification-requests.index');
    Route::get('verification-requests/{verificationRequest}', [AdminVerificationRequestController::class, 'show'])->name('verification-requests.show');
    Route::post('verification-requests/{verificationRequest}/approve', [AdminVerificationRequestController::class, 'approve'])->name('verification-requests.approve');
    Route::post('verification-requests/{verificationRequest}/reject', [AdminVerificationRequestController::class, 'reject'])->name('verification-requests.reject');
    Route::post('verification-requests/{verificationRequest}/request-information', [AdminVerificationRequestController::class, 'requestInformation'])->name('verification-requests.request-information');

    Route::get('attachments/{attachment}/download', AdminAttachmentDownloadController::class)->name('attachments.download');
});
