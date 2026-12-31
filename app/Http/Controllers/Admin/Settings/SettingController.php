<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Settings\UpdateSettingsRequest;
use App\Services\Settings\SettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;

/**
 * Platform settings editable from the dashboard (AD-22).
 */
class SettingController extends Controller
{
    public function __construct(private readonly SettingService $settingService) {}

    public function index(): JsonResponse
    {
        return $this->success($this->describedSettings());
    }

    public function update(UpdateSettingsRequest $request): JsonResponse
    {
        $this->settingService->update($request->user(), Arr::dot($request->validated()));

        return $this->success($this->describedSettings(), 'تم حفظ الإعدادات بنجاح');
    }

    /**
     * @return array<int, array{key: string, value: mixed, group: string, description: string, is_public: bool}>
     */
    private function describedSettings(): array
    {
        $values = $this->settingService->all();

        return collect(SettingService::DEFINITIONS)
            ->map(fn (array $definition, string $key) => [
                'key' => $key,
                'value' => $values[$key] ?? null,
                'group' => $definition['group'],
                'description' => $definition['description'],
                'is_public' => $definition['public'],
            ])
            ->values()
            ->all();
    }
}
