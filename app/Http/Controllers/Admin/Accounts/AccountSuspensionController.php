<?php

namespace App\Http\Controllers\Admin\Accounts;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ServiceRequests\ReasonRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\Accounts\AccountSuspensionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Suspend (store) or reactivate (destroy) a customer or merchant account.
 */
class AccountSuspensionController extends Controller
{
    public function __construct(private readonly AccountSuspensionService $accountSuspensionService) {}

    public function store(ReasonRequest $request, User $user): JsonResponse
    {
        $result = $this->accountSuspensionService->suspend($request->user(), $user, $request->validated('reason'));

        return $this->fromResult([...$result, 'data' => new UserResource($user)]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        $result = $this->accountSuspensionService->activate($request->user(), $user);

        return $this->fromResult([...$result, 'data' => new UserResource($user)]);
    }
}
