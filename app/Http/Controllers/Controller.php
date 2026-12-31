<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\LengthAwarePaginator;

abstract class Controller
{
    /**
     * Standardized success response.
     */
    protected function success(mixed $data = null, string $message = 'نجاح العملية', int $code = 200): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => $message,
            'data' => $data,
        ], $code);
    }

    /**
     * Standardized error response.
     *
     * @param  array<string, mixed>|null  $errors
     */
    protected function error(string $message = 'حدث خطأ ما', int $code = 500, ?array $errors = null): JsonResponse
    {
        $response = [
            'status' => 'error',
            'message' => $message,
        ];

        if ($errors) {
            $response['errors'] = $errors;
        }

        return response()->json($response, $code);
    }

    /**
     * Standardized paginated response, optionally transforming each item through an API resource.
     *
     * @param  LengthAwarePaginator<int, mixed>  $paginatedData
     * @param  class-string<JsonResource>|null  $resourceClass
     */
    protected function paginate(LengthAwarePaginator $paginatedData, string $message = 'تم جلب البيانات بنجاح', ?string $resourceClass = null): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => $message,
            'data' => $resourceClass ? $resourceClass::collection($paginatedData->getCollection()) : $paginatedData->items(),
            'meta' => [
                'current_page' => $paginatedData->currentPage(),
                'per_page' => $paginatedData->perPage(),
                'total' => $paginatedData->total(),
                'last_page' => $paginatedData->lastPage(),
            ],
        ]);
    }

    /**
     * Turn a service result array into a JSON response.
     *
     * @param  array{success: bool, message: string, status?: int, errors?: array<string, mixed>, data?: mixed}  $result
     */
    protected function fromResult(array $result, int $successCode = 200): JsonResponse
    {
        if (! $result['success']) {
            return $this->error($result['message'], $result['status'] ?? 400, $result['errors'] ?? null);
        }

        return $this->success($result['data'] ?? null, $result['message'], $result['status'] ?? $successCode);
    }
}
