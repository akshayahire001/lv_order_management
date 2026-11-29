<?php

namespace App\Console\Commands;

use App\Services\StaleOrderCancellationService;
use Illuminate\Console\Command;

class CancelStalePendingOrders extends Command
{
    /**
     * @var string
     */
    protected $signature = 'orders:cancel-stale-pending
                            {--minutes=30 : Cancel pending orders older than this many minutes}';

    /**
     * @var string
     */
    protected $description = 'Cancel pending orders older than 30 minutes and restore their stock';

    public function handle(StaleOrderCancellationService $service): int
    {
        $minutes = (int) $this->option('minutes');

        if ($minutes < 1) {
            $this->error('The --minutes option must be at least 1.');

            return self::FAILURE;
        }

        $count = $service->cancelStalePendingOrders($minutes);

        $this->info("Cancelled {$count} stale pending order(s) older than {$minutes} minute(s).");

        return self::SUCCESS;
    }
}