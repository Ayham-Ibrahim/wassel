<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Resources\AreaResource;
use App\Models\City;
use Illuminate\Http\JsonResponse;

class CityAreaController extends Controller
{
    public function index(int $city): JsonResponse
    {
        $activeCity = City::active()->findOrFail($city);

        return $this->success(AreaResource::collection($activeCity->areas()->active()->ordered()->get()), 'تم جلب المناطق بنجاح');
    }
}
