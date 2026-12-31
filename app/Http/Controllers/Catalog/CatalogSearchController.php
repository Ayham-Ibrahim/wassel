<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ServiceTypeResource;
use App\Models\Category;
use App\Models\ServiceType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Search subcategories and service types by name (CU-07).
 */
class CatalogSearchController extends Controller
{
    private const RESULT_LIMIT = 20;

    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate(
            ['q' => ['required', 'string', 'min:2', 'max:100']],
            ['q.required' => 'يرجى إدخال كلمة البحث.', 'q.min' => 'كلمة البحث يجب أن تحتوي على حرفين على الأقل.'],
        );
        $term = '%'.$validated['q'].'%';

        $categories = Category::sub()->available()
            ->where('name', 'like', $term)
            ->with('parent')
            ->ordered()
            ->limit(self::RESULT_LIMIT)
            ->get();

        $serviceTypes = ServiceType::available()
            ->where('name', 'like', $term)
            ->with('category.parent')
            ->ordered()
            ->limit(self::RESULT_LIMIT)
            ->get();

        return $this->success([
            'categories' => CategoryResource::collection($categories),
            'service_types' => ServiceTypeResource::collection($serviceTypes),
        ], 'تم البحث بنجاح');
    }
}
