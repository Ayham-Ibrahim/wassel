<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rejects requests from suspended users or deactivated admins even if they still hold a valid token.
 */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $account = $request->user();

        $isActive = match (true) {
            $account instanceof User => $account->isActive(),
            $account instanceof Admin => $account->is_active,
            default => true,
        };

        if (! $isActive) {
            return response()->json([
                'status' => 'error',
                'message' => 'تم تعطيل هذا الحساب، يرجى التواصل مع الإدارة',
                'errors' => ['code' => 'account_suspended'],
            ], 403);
        }

        return $next($request);
    }
}
