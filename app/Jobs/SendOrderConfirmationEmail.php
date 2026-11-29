<?php

namespace App\Jobs;

use App\Mail\OrderConfirmationMail;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendOrderConfirmationEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Maximum number of attempts. Laravel counts the first run as attempt 1, so the
     * job runs at most 3 times before it is moved to the failed_jobs table.
     */
    public int $tries = 3;

    /**
     * Seconds to wait before attempt 2 and attempt 3 (exponential-ish backoff).
     *
     * @var array<int, int>
     */
    public array $backoff = [10, 60];

    public int $timeout = 30;

    /**
     * If the order was deleted before the job ran, drop the job instead of failing.
     */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public Order $order)
    {
    }

    public function handle(): void
    {
        $order = $this->order->loadMissing(['items', 'user']);

        Mail::to($order->user)->send(new OrderConfirmationMail($order));
    }

    /**
     * Called once, after the final attempt has failed.
     */
    public function failed(Throwable $exception): void
    {
        Log::error('Order confirmation email permanently failed.', [
            'order_id' => $this->order->id,
            'attempts' => $this->tries,
            'error' => $exception->getMessage(),
        ]);
    }
}
