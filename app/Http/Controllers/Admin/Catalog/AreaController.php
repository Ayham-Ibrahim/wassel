<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Catalog\IndexCatalogRequest;
use App\Http\Requests\Admin\Catalog\SaveAreaRequest;
use App\Http\Resources\AreaResource;
use App\Models\Area;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AreaController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function index(IndexCatalogRequest $request): JsonResponse
    {
        $areas = Area::query()
            ->with('city')
            ->when($request->filled('search'), fn (Builder $query) => $query->where('name', 'like', '%'.$request->string('search').'%'))
            ->when($request->filled('is_active'), fn (Builder $query) => $query->where('is_active', $request->boolean('is_active')))
            ->when($request->filled('city_id'), fn (Builder $query) => $query->where('city_id', $request->integer('city_id')))
            ->ordered()
            ->paginate($request->perPage());

        return $this->paginate($areas, resourceClass: AreaResource::class);
    }

    public function store(SaveAreaRequest $request): JsonResponse
    {
        $area = Area::create($request->validated())->refresh();

        $this->auditLogger->recordCreated($request->user(), 'area.created', $area);

        return $this->success(new AreaResource($area->load('city')), 'تم إنشاء المنطقة بنجاح', 201);
    }

    public function show(Area $area): JsonResponse
    {
        return $this->success(new AreaResource($area->load('city')));
    }

    public function update(SaveAreaRequest $request, Area $area): JsonResponse
    {
        $this->auditLogger->recordUpdate($request->user(), 'area.updated', $area, $request->validated());

        return $this->success(new AreaResource($area->load('city')), 'تم تحديث المنطقة بنجاح');
    }

    public function destroy(Request $request, Area $area): JsonResponse
    {
        if ($area->isInUse()) {
            return $this->error('لا يمكن حذف منطقة مرتبطة بتجار أو طلبات، يمكنك تعطيلها بدلاً من ذلك', 409, ['code' => 'area_in_use']);
        }

        $this->auditLogger->recordDeleted($request->user(), 'area.deleted', $area);
        $area->delete();

        return $this->success(null, 'تم حذف المنطقة بنجاح');
    }
}
