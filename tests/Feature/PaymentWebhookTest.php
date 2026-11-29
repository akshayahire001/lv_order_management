<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_webhook_with_wrong_signature_is_rejected(): void
    {
        $order = Order::factory()->withItems([[Product::factory()->create(), 1]])->create();

        $this->postPaymentWebhook([
            'transaction_id' => 'txn_invalid_sig',
            'order_id' => $order->id,
        ], 'not-a-valid-signature')
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Invalid payment signature.']);

        $this->assertTrue($order->fresh()->isPending());
        $this->assertSame(0, Payment::count());
    }

    public function test_webhook_without_signature_header_is_rejected(): void
    {
        $order = Order::factory()->withItems([[Product::factory()->create(), 1]])->create();

        $this->postJson('/api/webhooks/payment', [
            'transaction_id' => 'txn_missing_sig',
            'order_id' => $order->id,
        ])
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Missing payment signature.']);
    }

    public function test_valid_webhook_marks_order_paid_and_records_payment(): void
    {
        $order = Order::factory()->withItems([[Product::factory()->create(), 1]])->create();

        $response = $this->postPaymentWebhook([
            'transaction_id' => 'txn_success_001',
            'order_id' => $order->id,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.duplicate', false)
            ->assertJsonPath('data.transaction_id', 'txn_success_001')
            ->assertJsonPath('data.order.status', 'paid');

        $order->refresh();
        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertNotNull($order->paid_at);

        $payment = Payment::where('transaction_id', 'txn_success_001')->first();
        $this->assertNotNull($payment);
        $this->assertSame($order->id, $payment->order_id);
    }

    public function test_repeated_webhook_with_same_transaction_id_is_idempotent(): void
    {
        $order = Order::factory()->withItems([[Product::factory()->create(), 1]])->create();

        $this->postPaymentWebhook([
            'transaction_id' => 'txn_idempotent_001',
            'order_id' => $order->id,
        ])->assertOk()->assertJsonPath('data.duplicate', false);

        $paidAt = $order->fresh()->paid_at;

        $this->postPaymentWebhook([
            'transaction_id' => 'txn_idempotent_001',
            'order_id' => $order->id,
        ])
            ->assertOk()
            ->assertJsonPath('data.duplicate', true)
            ->assertJsonPath('data.order.status', 'paid');

        $this->assertSame(1, Payment::where('transaction_id', 'txn_idempotent_001')->count());
        $this->assertTrue($order->fresh()->paid_at->equalTo($paidAt));
    }

    public function test_webhook_validates_payload(): void
    {
        $this->postPaymentWebhook([
            'transaction_id' => '',
            'order_id' => 999999,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['transaction_id', 'order_id']);
    }

    public function test_webhook_cannot_pay_cancelled_order(): void
    {
        $order = Order::factory()->cancelled()->withItems([[Product::factory()->create(), 1]])->create();

        $this->postPaymentWebhook([
            'transaction_id' => 'txn_cancelled',
            'order_id' => $order->id,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['order_id']);

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(0, Payment::count());
    }
}