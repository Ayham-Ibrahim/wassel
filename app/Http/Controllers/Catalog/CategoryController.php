<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;

/**
 * Category tree for the apps (loaded from the server so admins can change it without an app release).
 */
class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = Category::main()
            ->active()
            ->ordered()
            ->with(['children' => fn ($query) => $query->active()->ordered()])
            ->get();

        return $this->success(CategoryResource::collection($categories), 'تم جلب التصنيفات بنجاح');
    }
}
