<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryFieldResource;
use App\Models\Category;
use App\Models\CategoryField;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Dynamic questions the customer must answer when creating a request in a subcategory.
 */
class CategoryFieldController extends Controller
{
    public function index(Request $request, int $category): JsonResponse
    {
        $request->validate(['service_type_id' => ['nullable', 'integer']]);

        $subcategory = Category::sub()->available()->findOrFail($category);

        $fields = CategoryField::active()
            ->applicableTo($subcategory, $request->integer('service_type_id') ?: null)
            ->ordered()
            ->get();

        return $this->success(CategoryFieldResource::collection($fields), 'تم جلب حقول الطلب بنجاح');
    }
}
