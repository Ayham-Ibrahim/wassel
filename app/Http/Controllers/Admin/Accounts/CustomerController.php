<?php

namespace App\Http\Controllers\Admin\Accounts;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Accounts\IndexAccountRequest;
use App\Http\Requests\Admin\Accounts\UpdateCustomerRequest;
use App\Http\Resources\ServiceRequestResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

/**
 * Customer accounts in the admin dashboard (SRS §8.3).
 */
class CustomerController extends Controller
{
    private const RECENT_REQUESTS_LIMIT = 10;

    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function index(IndexAccountRequest $request): JsonResponse
    {
        $search = $request->string('search')->trim()->toString();

        $customers = User::customers()
            ->withCount('serviceRequests')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")))
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->input('status')))
            ->when($request->filled('from'), fn (Builder $query) => $query->where('created_at', '>=', $request->date('from')->startOfDay()))
            ->when($request->filled('to'), fn (Builder $query) => $query->where('created_at', '<=', $request->date('to')->endOfDay()))
            ->latest('id')
            ->paginate($request->integer('per_page', 25));

        return $this->paginate($customers, resourceClass: UserResource::class);
    }

    public function show(int $customer): JsonResponse
    {
        $customer = User::customers()->withCount('serviceRequests')->findOrFail($customer);

        $recentRequests = $customer->serviceRequests()
            ->with(['category', 'serviceType', 'city', 'area'])
            ->latest('id')
            ->limit(self::RECENT_REQUESTS_LIMIT)
            ->get();

        return $this->success([
            'customer' => new UserResource($customer),
            'requests_by_status' => $customer->serviceRequests()->toBase()
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
            'recent_requests' => ServiceRequestResource::collection($recentRequests),
        ]);
    }

    public function update(UpdateCustomerRequest $request, int $customer): JsonResponse
    {
        $customer = User::customers()->findOrFail($customer);

        $this->auditLogger->recordUpdate($request->user(), 'customer.updated', $customer, $request->validated());

        return $this->success(new UserResource($customer), 'تم تحديث بيانات المستخدم بنجاح');
    }
}
