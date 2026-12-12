<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The one place that decides what an API response looks like.
 *
 * Success: { "success": true,  "message": "...", "data": ... }
 * Error:   { "success": false, "message": "...", "errors": { "field": ["..."] } }
 */
final class ApiResponse
{
    /**
     * @param  JsonResource|array<string, mixed>|null  $data
     */
    public static function success(string $message, JsonResource|array|null $data = null, int $status = 200): JsonResponse
    {
        // A resource already puts itself under "data". A paginated list also adds "links" and "meta".
        $body = $data instanceof JsonResource
            ? $data->response()->getData(true)
            : ['data' => $data];

        return response()->json(['success' => true, 'message' => $message, ...$body], $status);
    }

    /**
     * Controllers do not need this: throw an exception and ApiExceptionHandler calls it.
     *
     * @param  array<string, list<string>>  $errors  validation messages for each field
     * @param  array<string, mixed>  $headers
     */
    public static function error(string $message, int $status, array $errors = [], array $headers = []): JsonResponse
    {
        $body = ['success' => false, 'message' => $message];

        if ($errors !== []) {
            $body['errors'] = $errors;
        }

        return response()->json($body, $status, $headers);
    }
}
