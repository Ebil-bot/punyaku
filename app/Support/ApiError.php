<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

class ApiError
{
    /**
     * @param  array<string, mixed>  $details
     */
    public static function response(
        string $code,
        string $message,
        int $status,
        array $details = [],
    ): JsonResponse {
        $payload = [
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ];
        if ($details !== []) {
            $payload['error']['details'] = $details;
        }

        return response()->json($payload, $status);
    }
}
