<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Resources\OfferDurationOptionResource;
use App\Models\OfferDurationOption;
use Illuminate\Http\JsonResponse;

class OfferDurationOptionController extends Controller
{
    public function index(): JsonResponse
    {
        return $this->success(
            OfferDurationOptionResource::collection(OfferDurationOption::active()->ordered()->get()),
            'تم جلب مدد استقبال العروض بنجاح',
        );
    }
}
