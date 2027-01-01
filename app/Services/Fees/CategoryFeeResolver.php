<?php

namespace App\Services\Fees;

use App\Models\Category;
use App\Models\CategoryFee;
use App\Services\Settings\SettingService;

/**
 * Finds the fees that apply to a subcategory: its own active fee, otherwise its main
 * category's active fee, otherwise the platform defaults from the settings.
 *
 * Active fees are loaded once per instance so listing many requests costs a single query.
 */
class CategoryFeeResolver
{
    /** @var array<int, CategoryFee>|null */
    private ?array $activeFees = null;

    public function __construct(private readonly SettingService $settingService) {}

    /**
     * @return array{offer_fee_points: int, selection_fee_points: int}
     */
    public function feesFor(Category $subcategory): array
    {
        $fee = $this->activeFee($subcategory->id) ?? ($subcategory->parent_id ? $this->activeFee($subcategory->parent_id) : null);

        if ($fee) {
            return ['offer_fee_points' => $fee->offer_fee_points, 'selection_fee_points' => $fee->selection_fee_points];
        }

        return [
            'offer_fee_points' => (int) $this->settingService->get('fees.default_offer_fee_points', 0),
            'selection_fee_points' => (int) $this->settingService->get('fees.default_selection_fee_points', 0),
        ];
    }

    public function offerFeeFor(Category $subcategory): int
    {
        return $this->feesFor($subcategory)['offer_fee_points'];
    }

    public function selectionFeeFor(Category $subcategory): int
    {
        return $this->feesFor($subcategory)['selection_fee_points'];
    }

    private function activeFee(int $categoryId): ?CategoryFee
    {
        $this->activeFees ??= CategoryFee::where('is_active', true)->get()->keyBy('category_id')->all();

        return $this->activeFees[$categoryId] ?? null;
    }
}
