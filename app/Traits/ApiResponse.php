<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;

/**
 * Standard Ghurbo JSON envelopes.
 *
 * Success: { success, message, data, meta }
 * Error:   { success, message, errors }
 */
trait ApiResponse
{
    protected function success(
        mixed $data = null,
        string $message = 'OK',
        int $status = 200,
        ?array $meta = null,
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'meta' => $meta,
        ], $status);
    }

    protected function error(
        string $message = 'Something went wrong.',
        mixed $errors = null,
        int $status = 400,
    ): JsonResponse {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
        ], $status);
    }
}
