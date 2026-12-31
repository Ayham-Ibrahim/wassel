<?php

namespace App\Http\Controllers\Admin\Accounts;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Accounts\IndexAccountRequest;
use App\Http\Requests\Admin\Accounts\UpdateMerchantRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Merchant accounts and their business profiles in the admin dashboard (SRS §8.4).
 */
class MerchantController extends Controller
{
    private const PROFILE_RELATIONS = ['merchantProfile.city', 'merchantProfile.area', 'merchantProfile.categories'];

    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function index(IndexAccountRequest $request): JsonResponse
    {
        $search = $request->string('search')->trim()->toString();

        $merchants = User::merchants()
            ->with(['merchantProfile.city', 'merchantProfile.area'])
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhereHas('merchantProfile', fn (Builder $profile) => $profile->where('business_name', 'like', "%{$search}%"))))
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->input('status')))
            ->when($request->filled('verification_status'), fn (Builder $query) => $query->whereRelation('merchantProfile', 'verification_status', $request->input('verification_status')))
            ->when($request->filled('city_id'), fn (Builder $query) => $query->whereRelation('merchantProfile', 'city_id', $request->integer('city_id')))
            ->when($request->filled('category_id'), fn (Builder $query) => $query->whereHas('merchantProfile.categories', fn (Builder $categories) => $categories->whereKey($request->integer('category_id'))))
            ->when($request->filled('has_profile'), fn (Builder $query) => $request->boolean('has_profile') ? $query->has('merchantProfile') : $query->doesntHave('merchantProfile'))
            ->when($request->filled('from'), fn (Builder $query) => $query->where('created_at', '>=', $request->date('from')->startOfDay()))
            ->when($request->filled('to'), fn (Builder $query) => $query->where('created_at', '<=', $request->date('to')->endOfDay()))
            ->latest('id')
            ->paginate($request->integer('per_page', 25));

        return $this->paginate($merchants, resourceClass: UserResource::class);
    }

    public function show(int $merchant): JsonResponse
    {
        $merchant = User::merchants()->with(self::PROFILE_RELATIONS)->findOrFail($merchant);

        return $this->success(new UserResource($merchant));
    }

    public function update(UpdateMerchantRequest $request, int $merchant): JsonResponse
    {
        $merchant = User::merchants()->with('merchantProfile')->findOrFail($merchant);
        $profileAttributes = Arr::except($request->validated(), ['name']);

        if ($profileAttributes !== [] && ! $merchant->merchantProfile) {
            return $this->error('لم يستكمل التاجر ملفه التجاري بعد', 409, ['code' => 'profile_not_completed']);
        }

        DB::transaction(function () use ($request, $merchant, $profileAttributes): void {
            if ($request->has('name')) {
                $this->auditLogger->recordUpdate($request->user(), 'merchant.updated', $merchant, ['name' => $request->validated('name')]);
            }

            if ($profileAttributes !== []) {
                $this->auditLogger->recordUpdate($request->user(), 'merchant_profile.updated', $merchant->merchantProfile, $profileAttributes);
            }
        });

        return $this->success(new UserResource($merchant->load(self::PROFILE_RELATIONS)), 'تم تحديث بيانات التاجر بنجاح');
    }
}
