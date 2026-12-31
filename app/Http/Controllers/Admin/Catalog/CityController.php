<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Catalog\IndexCatalogRequest;
use App\Http\Requests\Admin\Catalog\SaveCityRequest;
use App\Http\Resources\CityResource;
use App\Models\City;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CityController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function index(IndexCatalogRequest $request): JsonResponse
    {
        $cities = City::query()
            ->withCount('areas')
            ->when($request->filled('search'), fn (Builder $query) => $query->where('name', 'like', '%'.$request->string('search').'%'))
            ->when($request->filled('is_active'), fn (Builder $query) => $query->where('is_active', $request->boolean('is_active')))
            ->ordered()
            ->paginate($request->perPage());

        return $this->paginate($cities, resourceClass: CityResource::class);
    }

    public function store(SaveCityRequest $request): JsonResponse
    {
        $city = City::create($request->validated())->refresh();

        $this->auditLogger->recordCreated($request->user(), 'city.created', $city);

        return $this->success(new CityResource($city->loadCount('areas')), 'تم إنشاء المدينة بنجاح', 201);
    }

    public function show(City $city): JsonResponse
    {
        return $this->success(new CityResource($city->load(['areas' => fn ($query) => $query->ordered()])->loadCount('areas')));
    }

    public function update(SaveCityRequest $request, City $city): JsonResponse
    {
        $this->auditLogger->recordUpdate($request->user(), 'city.updated', $city, $request->validated());

        return $this->success(new CityResource($city->loadCount('areas')), 'تم تحديث المدينة بنجاح');
    }

    public function destroy(Request $request, City $city): JsonResponse
    {
        if ($city->isInUse()) {
            return $this->error('لا يمكن حذف مدينة مرتبطة بمناطق أو تجار أو طلبات، يمكنك تعطيلها بدلاً من ذلك', 409, ['code' => 'city_in_use']);
        }

        $this->auditLogger->recordDeleted($request->user(), 'city.deleted', $city);
        $city->delete();

        return $this->success(null, 'تم حذف المدينة بنجاح');
    }
}
