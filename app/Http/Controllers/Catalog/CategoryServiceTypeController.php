<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Resources\ServiceTypeResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;

/**
 * Active service types of an available subcategory.
 */
class CategoryServiceTypeController extends Controller
{
    public function index(int $category): JsonResponse
    {
        $subcategory = Category::sub()->available()->findOrFail($category);

        return $this->success(
            ServiceTypeResource::collection($subcategory->serviceTypes()->active()->ordered()->get()),
            'تم جلب أنواع الخدمات بنجاح',
        );
    }
}
