<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Webhook\PaymentWebhookRequest;
use App\Http\Resources\PaymentWebhookResource;
use App\Services\PaymentWebhookService;
use Illuminate\Http\JsonResponse;

class PaymentWebhookController extends Controller
{
    public function __construct(private readonly PaymentWebhookService $paymentWebhookService)
    {
    }

    public function __invoke(PaymentWebhookRequest $request): JsonResponse
    {
        $result = $this->paymentWebhookService->handle(
            $request->validated('transaction_id'),
            (int) $request->validated('order_id'),
        );

        return (new PaymentWebhookResource($result))
            ->response()
            ->setStatusCode(200);
    }
}