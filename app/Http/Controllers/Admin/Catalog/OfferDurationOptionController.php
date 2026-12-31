<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Catalog\SaveOfferDurationOptionRequest;
use App\Http\Resources\OfferDurationOptionResource;
use App\Models\OfferDurationOption;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Requests store a snapshot of the chosen hours, so options can be freely edited or deleted.
 * At most one option is the default.
 */
class OfferDurationOptionController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function index(): JsonResponse
    {
        return $this->success(OfferDurationOptionResource::collection(OfferDurationOption::ordered()->get()));
    }

    public function store(SaveOfferDurationOptionRequest $request): JsonResponse
    {
        $option = DB::transaction(function () use ($request): OfferDurationOption {
            $option = OfferDurationOption::create($request->validated());
            $this->clearOtherDefaults($option);

            return $option;
        });

        $this->auditLogger->recordCreated($request->user(), 'offer_duration_option.created', $option);

        return $this->success(new OfferDurationOptionResource($option->refresh()), 'تم إنشاء مدة استقبال العروض بنجاح', 201);
    }

    public function show(OfferDurationOption $offerDurationOption): JsonResponse
    {
        return $this->success(new OfferDurationOptionResource($offerDurationOption));
    }

    public function update(SaveOfferDurationOptionRequest $request, OfferDurationOption $offerDurationOption): JsonResponse
    {
        DB::transaction(function () use ($request, $offerDurationOption): void {
            $this->auditLogger->recordUpdate($request->user(), 'offer_duration_option.updated', $offerDurationOption, $request->validated());
            $this->clearOtherDefaults($offerDurationOption);
        });

        return $this->success(new OfferDurationOptionResource($offerDurationOption), 'تم تحديث مدة استقبال العروض بنجاح');
    }

    public function destroy(Request $request, OfferDurationOption $offerDurationOption): JsonResponse
    {
        $this->auditLogger->recordDeleted($request->user(), 'offer_duration_option.deleted', $offerDurationOption);
        $offerDurationOption->delete();

        return $this->success(null, 'تم حذف مدة استقبال العروض بنجاح');
    }

    private function clearOtherDefaults(OfferDurationOption $option): void
    {
        if ($option->is_default) {
            OfferDurationOption::whereKeyNot($option->id)->where('is_default', true)->update(['is_default' => false]);
        }
    }
}
