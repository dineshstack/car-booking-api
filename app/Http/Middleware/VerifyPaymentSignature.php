<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyPaymentSignature
{
    /**
     * Accept the request only if X-Signature is the HMAC-SHA256 of the raw body.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('services.payments.webhook_secret');
        $signature = (string) $request->header('X-Signature');
        $expected = hash_hmac('sha256', $request->getContent(), $secret);

        // Fail closed if the secret is not configured. hash_equals() compares in
        // constant time, so response timing does not leak the expected signature.
        if ($secret === '' || ! hash_equals($expected, $signature)) {
            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        return $next($request);
    }
}
