<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;
use Illuminate\Support\Facades\Schema;

/**
 * Backfill orders.order_number for rows created before the column existed.
 *
 * Replaces the public GET /generateOrderNumber route, which anyone could hit
 * and which re-rolled the number of EVERY order on each run — this one only
 * fills the rows that have none.
 */
class GenerateOrderNumbers extends Command
{
    use ConfirmableTrait;

    protected $signature = 'orders:generate-numbers
                            {--force : Skip the production confirmation}';

    protected $description = 'Give every order without one a unique 6-digit order number';

    public function handle(): int
    {
        if (! Schema::hasColumn('orders', 'order_number')) {
            $this->error('orders.order_number does not exist yet — run `php artisan migrate` first.');

            return self::FAILURE;
        }

        if (! $this->confirmToProceed()) {
            return self::FAILURE;
        }

        $pending = Order::whereNull('order_number')->count();

        if ($pending === 0) {
            $this->info('Every order already has a number.');

            return self::SUCCESS;
        }

        $this->info("Filling {$pending} order(s)…");

        // Keep the numbers already in use in memory so each new one is unique
        // without a query per attempt.
        $taken = Order::whereNotNull('order_number')->pluck('order_number')->flip();
        $bar = $this->output->createProgressBar($pending);

        Order::whereNull('order_number')
            ->orderBy('id')
            ->chunkById(200, function ($orders) use (&$taken, $bar) {
                foreach ($orders as $order) {
                    do {
                        $number = (string) random_int(100000, 999999);
                    } while ($taken->has($number));

                    $taken->put($number, true);

                    $order->forceFill(['order_number' => $number])->saveQuietly();
                    $bar->advance();
                }
            });

        $bar->finish();
        $this->newLine(2);
        $this->info("Done — {$pending} order(s) numbered.");

        return self::SUCCESS;
    }
}
