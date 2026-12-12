<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

class ApiResponse
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public static function ok(mixed $data, array $meta = [], int $status = 200): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'data' => $data,
            'meta' => array_merge(['timestamp' => now()->toIso8601String()], $meta),
        ], $status);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public static function created(mixed $data, array $meta = []): JsonResponse
    {
        return self::ok($data, $meta, 201);
    }

    /**
     * @param  array<string, mixed>  $errors
     */
    public static function error(string $message, int $status = 422, array $errors = []): JsonResponse
    {
        $body = [
            'status' => 'error',
            'message' => $message,
        ];

        if ($errors !== []) {
            $body['errors'] = $errors;
        }

        return response()->json($body, $status);
    }
}
