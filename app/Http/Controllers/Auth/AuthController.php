<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ConfirmOtpRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\LogoutRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResendOtpRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Services\Auth\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Phone + OTP authentication shared by the customer and merchant apps
 * (the app sends its `account_type`).
 */
class AuthController extends Controller
{
    public function __construct(private readonly AuthService $authService) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        return $this->fromResult($this->authService->register($request->validated(), $request->ip()));
    }

    public function confirmRegistration(ConfirmOtpRequest $request): JsonResponse
    {
        return $this->fromResult($this->authService->confirmRegistration($request->validated()));
    }

    public function login(LoginRequest $request): JsonResponse
    {
        return $this->fromResult($this->authService->login($request->validated(), $request->ip()));
    }

    public function confirmLogin(ConfirmOtpRequest $request): JsonResponse
    {
        return $this->fromResult($this->authService->confirmLogin($request->validated()));
    }

    public function resendOtp(ResendOtpRequest $request): JsonResponse
    {
        return $this->fromResult($this->authService->resendOtp($request->validated(), $request->ip()));
    }

    public function logout(LogoutRequest $request): JsonResponse
    {
        $this->authService->logout($request->user(), $request->validated('fcm_token'));

        return $this->success(null, 'تم تسجيل الخروج بنجاح');
    }

    public function profile(Request $request): JsonResponse
    {
        return $this->success(new UserResource($request->user()), 'تم جلب بيانات الملف الشخصي بنجاح');
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $this->authService->updateProfile($request->user(), $request->validated());

        return $this->success(new UserResource($user), 'تم تحديث الملف الشخصي بنجاح');
    }

    public function deleteAccount(Request $request): JsonResponse
    {
        $this->authService->deleteAccount($request->user());

        return $this->success(null, 'تم حذف الحساب بنجاح');
    }
}
