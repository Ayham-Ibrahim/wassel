<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Auth\LoginRequest;
use App\Http\Resources\AdminResource;
use App\Services\Auth\AdminAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly AdminAuthService $adminAuthService) {}

    public function login(LoginRequest $request): JsonResponse
    {
        return $this->fromResult($this->adminAuthService->login($request->validated()));
    }

    public function logout(Request $request): JsonResponse
    {
        $this->adminAuthService->logout($request->user());

        return $this->success(null, 'تم تسجيل الخروج بنجاح');
    }

    public function profile(Request $request): JsonResponse
    {
        return $this->success(new AdminResource($request->user()), 'تم جلب بيانات الحساب بنجاح');
    }
}
