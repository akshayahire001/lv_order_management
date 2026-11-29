<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class PaymentWebhookService
{
    /**
     * @return array{duplicate: bool, order: Order, payment: Payment}
     */
    public function handle(string $transactionId, int $orderId): array
    {
        $existing = Payment::where('transaction_id', $transactionId)->first();

        if ($existing) {
            return $this->duplicateResult($existing);
        }

        return Payment::query()->getConnection()->transaction(function () use ($transactionId, $orderId) {
            $existing = Payment::where('transaction_id', $transactionId)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return $this->duplicateResult($existing);
            }

            /** @var Order|null $order */
            $order = Order::query()->lockForUpdate()->find($orderId);

            if (! $order) {
                throw (new ModelNotFoundException)->setModel(Order::class, [$orderId]);
            }

            if ($order->status === OrderStatus::Paid && $order->payment()->exists()) {
                return [
                    'duplicate' => true,
                    'order' => $order,
                    'payment' => $order->payment,
                ];
            }

            if ($order->status === OrderStatus::Cancelled) {
                throw ValidationException::withMessages([
                    'order_id' => ['Cannot pay a cancelled order.'],
                ]);
            }

            if ($order->status !== OrderStatus::Pending) {
                throw ValidationException::withMessages([
                    'order_id' => ["Order cannot be paid while in status '{$order->status->value}'."],
                ]);
            }

            try {
                $payment = Payment::create([
                    'order_id' => $order->id,
                    'transaction_id' => $transactionId,
                ]);
            } catch (UniqueConstraintViolationException $exception) {
                $existing = Payment::where('transaction_id', $transactionId)->first();

                if ($existing) {
                    return $this->duplicateResult($existing);
                }

                throw $exception;
            }

            $order->update([
                'status' => OrderStatus::Paid,
                'paid_at' => now(),
            ]);

            return [
                'duplicate' => false,
                'order' => $order->fresh(),
                'payment' => $payment,
            ];
        });
    }

    /**
     * @return array{duplicate: bool, order: Order, payment: Payment}
     */
    private function duplicateResult(Payment $payment): array
    {
        return [
            'duplicate' => true,
            'order' => $payment->order()->firstOrFail(),
            'payment' => $payment,
        ];
    }
}