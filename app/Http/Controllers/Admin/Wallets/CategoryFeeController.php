<?php

namespace App\Http\Controllers\Admin\Wallets;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Wallets\SaveCategoryFeeRequest;
use App\Http\Resources\CategoryFeeResource;
use App\Models\Category;
use App\Models\CategoryFee;
use App\Services\AuditLogger;
use App\Services\Settings\SettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Offer and selection fees per category (SRS §8.10). A subcategory without its own fee uses its
 * main category's fee, and a category without any uses the default fees from the settings.
 */
class CategoryFeeController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger, private readonly SettingService $settingService) {}

    public function index(): JsonResponse
    {
        return $this->success([
            'defaults' => [
                'offer_fee_points' => (int) $this->settingService->get('fees.default_offer_fee_points', 0),
                'selection_fee_points' => (int) $this->settingService->get('fees.default_selection_fee_points', 0),
            ],
            'fees' => CategoryFeeResource::collection(CategoryFee::with('category')->orderBy('category_id')->get()),
        ]);
    }

    public function update(SaveCategoryFeeRequest $request, Category $category): JsonResponse
    {
        $fee = CategoryFee::firstOrNew(['category_id' => $category->id]);
        $attributes = [...$request->validated(), 'updated_by_admin_id' => $request->user()->id];

        if ($fee->exists) {
            $this->auditLogger->recordUpdate($request->user(), 'category_fee.updated', $fee, $attributes);
        } else {
            $fee->fill($attributes)->save();
            $this->auditLogger->recordCreated($request->user(), 'category_fee.created', $fee);
        }

        return $this->success(new CategoryFeeResource($fee->refresh()->load('category')), 'تم حفظ رسوم التصنيف بنجاح');
    }

    public function destroy(Request $request, Category $category): JsonResponse
    {
        $fee = CategoryFee::where('category_id', $category->id)->firstOrFail();

        $this->auditLogger->recordDeleted($request->user(), 'category_fee.deleted', $fee);
        $fee->delete();

        return $this->success(null, 'تم حذف الرسوم المخصصة، وسيتم تطبيق رسوم التصنيف الرئيسي أو الرسوم الافتراضية');
    }
}
