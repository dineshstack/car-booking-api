<?php

namespace App\Http\Controllers\Api;

use App\Actions\RecordPaymentEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentWebhookRequest;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

class PaymentWebhookController extends Controller
{
    /**
     * A duplicate delivery also gets 200, so the provider stops retrying it.
     */
    public function __invoke(PaymentWebhookRequest $request, RecordPaymentEvent $recordPaymentEvent): JsonResponse
    {
        $isNew = $recordPaymentEvent->handle(
            $request->string('event_id')->toString(),
            $request->string('type')->toString(),
            $request->integer('booking_id'),
            $request->json()->all(),
        );

        return ApiResponse::success('Payment event received.', ['duplicate' => ! $isNew]);
    }
}
