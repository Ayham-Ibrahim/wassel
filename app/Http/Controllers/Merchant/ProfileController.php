<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Merchant\UpdateMerchantProfileRequest;
use App\Http\Resources\MerchantProfileResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * The merchant's business profile, completed right after registration (SRS §6.1–6.2).
 */
class ProfileController extends Controller
{
    private const RELATIONS = ['city', 'area', 'categories'];

    public function show(Request $request): JsonResponse
    {
        $profile = $request->user()->merchantProfile?->load(self::RELATIONS);

        return $this->success([
            'is_completed' => $profile !== null,
            'profile' => $profile ? new MerchantProfileResource($profile) : null,
        ]);
    }

    public function update(UpdateMerchantProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $attributes = Arr::except($request->validated(), ['logo', 'category_ids']);
        $previousLogo = $user->merchantProfile?->logo_path;

        if ($request->hasFile('logo')) {
            $attributes['logo_path'] = $request->file('logo')->store('merchant-logos', 'public');
        }

        $profile = DB::transaction(function () use ($user, $attributes, $request) {
            $profile = $user->merchantProfile()->updateOrCreate([], $attributes);
            $profile->categories()->sync($request->validated('category_ids'));

            return $profile;
        });

        if ($previousLogo && $previousLogo !== $profile->logo_path) {
            Storage::disk('public')->delete($previousLogo);
        }

        return $this->success([
            'is_completed' => true,
            'profile' => new MerchantProfileResource($profile->refresh()->load(self::RELATIONS)),
        ], 'تم حفظ الملف التجاري بنجاح');
    }
}
