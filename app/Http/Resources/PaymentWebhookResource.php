<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin array{duplicate: bool, order: \App\Models\Order, payment: \App\Models\Payment}
 */
class PaymentWebhookResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'duplicate' => $this->resource['duplicate'],
            'transaction_id' => $this->resource['payment']->transaction_id,
            'order' => new OrderResource($this->resource['order']),
        ];
    }
}