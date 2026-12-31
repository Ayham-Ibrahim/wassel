<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Catalog\IndexCatalogRequest;
use App\Http\Requests\Admin\Catalog\SaveCategoryFieldRequest;
use App\Http\Resources\CategoryFieldResource;
use App\Models\CategoryField;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Deleting a field is allowed: existing answers keep a snapshot of its key and label.
 */
class CategoryFieldController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function index(IndexCatalogRequest $request): JsonResponse
    {
        $fields = CategoryField::query()
            ->when($request->filled('search'), fn (Builder $query) => $query->where('label', 'like', '%'.$request->string('search').'%'))
            ->when($request->filled('is_active'), fn (Builder $query) => $query->where('is_active', $request->boolean('is_active')))
            ->when($request->filled('category_id'), fn (Builder $query) => $query->where('category_id', $request->integer('category_id')))
            ->ordered()
            ->paginate($request->perPage());

        return $this->paginate($fields, resourceClass: CategoryFieldResource::class);
    }

    public function store(SaveCategoryFieldRequest $request): JsonResponse
    {
        $field = CategoryField::create($request->validated());

        $this->auditLogger->recordCreated($request->user(), 'category_field.created', $field);

        return $this->success(new CategoryFieldResource($field->refresh()), 'تم إنشاء الحقل بنجاح', 201);
    }

    public function show(CategoryField $categoryField): JsonResponse
    {
        return $this->success(new CategoryFieldResource($categoryField));
    }

    public function update(SaveCategoryFieldRequest $request, CategoryField $categoryField): JsonResponse
    {
        $this->auditLogger->recordUpdate($request->user(), 'category_field.updated', $categoryField, $request->validated());

        return $this->success(new CategoryFieldResource($categoryField), 'تم تحديث الحقل بنجاح');
    }

    public function destroy(Request $request, CategoryField $categoryField): JsonResponse
    {
        $this->auditLogger->recordDeleted($request->user(), 'category_field.deleted', $categoryField);
        $categoryField->delete();

        return $this->success(null, 'تم حذف الحقل بنجاح');
    }
}
