<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Catalog\IndexCatalogRequest;
use App\Http\Requests\Admin\Catalog\SaveCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

class CategoryController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function index(IndexCatalogRequest $request): JsonResponse
    {
        $categories = Category::query()
            ->with('parent')
            ->withCount(['children', 'serviceTypes'])
            ->when($request->filled('search'), fn (Builder $query) => $query->where('name', 'like', '%'.$request->string('search').'%'))
            ->when($request->filled('is_active'), fn (Builder $query) => $query->where('is_active', $request->boolean('is_active')))
            ->when($request->input('level') === 'main', fn (Builder $query) => $query->main())
            ->when($request->input('level') === 'sub', fn (Builder $query) => $query->sub())
            ->when($request->filled('parent_id'), fn (Builder $query) => $query->where('parent_id', $request->integer('parent_id')))
            ->ordered()
            ->paginate($request->perPage());

        return $this->paginate($categories, resourceClass: CategoryResource::class);
    }

    public function store(SaveCategoryRequest $request): JsonResponse
    {
        $attributes = Arr::except($request->validated(), ['icon']);

        if ($request->hasFile('icon')) {
            $attributes['icon_path'] = $request->file('icon')->store('category-icons', 'public');
        }

        $category = Category::create($attributes)->refresh();

        $this->auditLogger->recordCreated($request->user(), 'category.created', $category);

        return $this->success(new CategoryResource($category->loadCount(['children', 'serviceTypes'])), 'تم إنشاء التصنيف بنجاح', 201);
    }

    public function show(Category $category): JsonResponse
    {
        $category->load(['parent', 'children' => fn ($query) => $query->ordered()])->loadCount(['children', 'serviceTypes']);

        return $this->success(new CategoryResource($category));
    }

    /**
     * Summary of update
     */
    public function update(SaveCategoryRequest $request, Category $category): JsonResponse
    {
        $attributes = Arr::except($request->validated(), ['icon']);
        $previousIcon = $category->icon_path;

        if ($request->hasFile('icon')) {
            $attributes['icon_path'] = $request->file('icon')->store('category-icons', 'public');
        }

        $this->auditLogger->recordUpdate($request->user(), 'category.updated', $category, $attributes);

        if ($previousIcon && $previousIcon !== $category->icon_path) {
            Storage::disk('public')->delete($previousIcon);
        }

        return $this->success(new CategoryResource($category->loadCount(['children', 'serviceTypes'])), 'تم تحديث التصنيف بنجاح');
    }

    public function destroy(Request $request, Category $category): JsonResponse
    {
        if ($category->isInUse()) {
            return $this->error('لا يمكن حذف التصنيف لارتباطه بتصنيفات أو خدمات أو طلبات، يمكنك تعطيله بدلاً من ذلك', 409, ['code' => 'category_in_use']);
        }

        $this->auditLogger->recordDeleted($request->user(), 'category.deleted', $category);
        $category->delete();

        return $this->success(null, 'تم حذف التصنيف بنجاح');
    }
}
