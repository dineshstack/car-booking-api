<?php

namespace App\Exceptions;

use App\Http\Responses\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Turns every exception thrown during an API request into the standard error response.
 * Registered in bootstrap/app.php. Returning null leaves the exception to Laravel.
 */
final class ApiExceptionHandler
{
    public static function render(Throwable $e): ?JsonResponse
    {
        return match (true) {
            // Already holds a finished response.
            $e instanceof HttpResponseException => null,

            // 422: a Form Request rejected the input.
            $e instanceof ValidationException => ApiResponse::error($e->getMessage(), $e->status, $e->errors()),

            // 401: no token, or a wrong one.
            $e instanceof AuthenticationException => ApiResponse::error('A valid API token is required.', 401),

            // 403, 404, 405, 409, 429 and anything from abort().
            $e instanceof HttpExceptionInterface => ApiResponse::error(
                self::message($e),
                $e->getStatusCode(),
                headers: $e->getHeaders(),
            ),

            // 500: a bug. Developers see Laravel's full error; clients never see the details.
            default => config('app.debug') ? null : ApiResponse::error('Something went wrong. Please try again later.', 500),
        };
    }

    private static function message(HttpExceptionInterface $e): string
    {
        $cause = $e->getPrevious();

        // Laravel's own message here would reveal the class name: "No query results for model [App\Models\Profile]".
        if ($cause instanceof ModelNotFoundException) {
            return class_basename($cause->getModel()).' not found.';
        }

        return $e->getMessage() ?: Response::$statusTexts[$e->getStatusCode()] ?? 'Error';
    }
}
