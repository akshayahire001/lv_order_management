<?php

namespace Tests\Feature;

use App\Jobs\SendOrderConfirmationEmail;
use App\Mail\OrderConfirmationMail;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class OrderConfirmationEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_placing_an_order_dispatches_the_confirmation_job(): void
    {
        Queue::fake();

        $customer = User::factory()->customer()->create();
        $product = Product::factory()->create(['stock_quantity' => 5]);
        Sanctum::actingAs($customer);

        $response = $this->postJson('/api/orders', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertCreated();

        Queue::assertPushed(
            SendOrderConfirmationEmail::class,
            fn (SendOrderConfirmationEmail $job) => $job->order->id === $response->json('data.id')
        );
        Queue::assertPushed(SendOrderConfirmationEmail::class, 1);
    }

    public function test_no_job_is_dispatched_when_the_order_fails(): void
    {
        Queue::fake();

        $product = Product::factory()->create(['stock_quantity' => 1]);
        Sanctum::actingAs(User::factory()->customer()->create());

        $this->postJson('/api/orders', [
            'items' => [['product_id' => $product->id, 'quantity' => 5]],
        ])->assertStatus(422);

        Queue::assertNothingPushed();
    }

    public function test_job_is_queued_and_configured_to_try_three_times(): void
    {
        $job = new SendOrderConfirmationEmail(Order::factory()->create());

        $this->assertInstanceOf(ShouldQueue::class, $job);
        $this->assertSame(3, $job->tries);
        $this->assertSame([10, 60], $job->backoff);
    }

    public function test_job_sends_confirmation_email_to_the_customer(): void
    {
        Mail::fake();

        $customer = User::factory()->customer()->create(['name' => 'Jane Doe']);
        $product = Product::factory()->create(['name' => 'Wireless Mouse', 'price' => 25.99]);
        $order = Order::factory()->for($customer)->withItems([[$product, 2]])->create();

        (new SendOrderConfirmationEmail($order))->handle();

        Mail::assertSent(OrderConfirmationMail::class, function (OrderConfirmationMail $mail) use ($customer, $order) {
            return $mail->hasTo($customer->email)
                && $mail->order->is($order)
                && $mail->envelope()->subject === "Order #{$order->id} confirmation";
        });
    }

    public function test_email_body_contains_order_details(): void
    {
        $customer = User::factory()->customer()->create(['name' => 'Jane Doe']);
        $product = Product::factory()->create(['name' => 'Wireless Mouse', 'sku' => 'SKU-MOUSE-001', 'price' => 25.99]);
        $order = Order::factory()->for($customer)->withItems([[$product, 2]])->create();

        $html = (new OrderConfirmationMail($order->load(['items', 'user'])))->render();

        $this->assertStringContainsString('Jane Doe', $html);
        $this->assertStringContainsString("#{$order->id}", $html);
        $this->assertStringContainsString('Wireless Mouse', $html);
        $this->assertStringContainsString('SKU-MOUSE-001', $html);
        $this->assertStringContainsString('51.98', $html);
    }

    public function test_failing_job_is_attempted_three_times_then_moved_to_failed_jobs(): void
    {
        // Use the real database queue (phpunit.xml defaults to sync) so retries are real.
        config(['queue.default' => 'database']);

        $order = Order::factory()->withItems([[Product::factory()->create(), 1]])->create();

        Mail::shouldReceive('to')->times(3)->andThrow(new RuntimeException('SMTP down'));

        SendOrderConfirmationEmail::dispatch($order);
        $this->assertSame(1, DB::table('jobs')->count());

        foreach (range(1, 3) as $attempt) {
            // Skip the backoff delay instead of sleeping.
            DB::table('jobs')->update(['available_at' => now()->subSecond()->timestamp]);

            Artisan::call('queue:work', ['--once' => true, '--queue' => 'default']);

            if ($attempt < 3) {
                $this->assertSame(1, DB::table('jobs')->count(), "Job should be released for retry after attempt {$attempt}");
                $this->assertSame(0, DB::table('failed_jobs')->count());
            }
        }

        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertSame(1, DB::table('failed_jobs')->count());
    }
}
