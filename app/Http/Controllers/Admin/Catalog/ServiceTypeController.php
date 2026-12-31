<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Catalog\IndexCatalogRequest;
use App\Http\Requests\Admin\Catalog\SaveServiceTypeRequest;
use App\Http\Resources\ServiceTypeResource;
use App\Models\ServiceType;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceTypeController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function index(IndexCatalogRequest $request): JsonResponse
    {
        $serviceTypes = ServiceType::query()
            ->with('category.parent')
            ->when($request->filled('search'), fn (Builder $query) => $query->where('name', 'like', '%'.$request->string('search').'%'))
            ->when($request->filled('is_active'), fn (Builder $query) => $query->where('is_active', $request->boolean('is_active')))
            ->when($request->filled('category_id'), fn (Builder $query) => $query->where('category_id', $request->integer('category_id')))
            ->when($request->filled('parent_id'), fn (Builder $query) => $query->whereRelation('category', 'parent_id', $request->integer('parent_id')))
            ->ordered()
            ->paginate($request->perPage());

        return $this->paginate($serviceTypes, resourceClass: ServiceTypeResource::class);
    }

    public function store(SaveServiceTypeRequest $request): JsonResponse
    {
        $serviceType = ServiceType::create($request->validated())->refresh();

        $this->auditLogger->recordCreated($request->user(), 'service_type.created', $serviceType);

        return $this->success(new ServiceTypeResource($serviceType->load('category.parent')), 'تم إنشاء نوع الخدمة بنجاح', 201);
    }

    public function show(ServiceType $serviceType): JsonResponse
    {
        return $this->success(new ServiceTypeResource($serviceType->load('category.parent')));
    }

    public function update(SaveServiceTypeRequest $request, ServiceType $serviceType): JsonResponse
    {
        $this->auditLogger->recordUpdate($request->user(), 'service_type.updated', $serviceType, $request->validated());

        return $this->success(new ServiceTypeResource($serviceType->load('category.parent')), 'تم تحديث نوع الخدمة بنجاح');
    }

    public function destroy(Request $request, ServiceType $serviceType): JsonResponse
    {
        if ($serviceType->isInUse()) {
            return $this->error('لا يمكن حذف نوع خدمة مرتبط بطلبات أو حقول، يمكنك تعطيله بدلاً من ذلك', 409, ['code' => 'service_type_in_use']);
        }

        $this->auditLogger->recordDeleted($request->user(), 'service_type.deleted', $serviceType);
        $serviceType->delete();

        return $this->success(null, 'تم حذف نوع الخدمة بنجاح');
    }
}
