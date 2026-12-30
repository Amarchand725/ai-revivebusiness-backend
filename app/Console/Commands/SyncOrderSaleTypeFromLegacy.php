<?php

namespace App\Console\Commands;

use App\Enum\SaleTypeEnum;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;
use Illuminate\Support\Facades\DB;

/**
 * One-off repair: restore orders.sale_type from the legacy database.
 *
 * The old invoices carry the real sale type ("Sales", "Upsell", "Referral",
 * "Referral Upsell"); the migration flattened those into orders and some rows
 * were later overwritten, losing the referral distinction. Legacy invoice ids
 * were preserved on migration, so invoices.id is the bridge:
 *
 *     orders <- invoices.order_id <- invoices.id = legacy invoices.id
 *
 * An order can hold several invoices (one order per lead). The channel never
 * differs inside an order, only front vs up does, so the EARLIEST legacy
 * invoice — the sale that opened the order — decides the value.
 *
 * Reads the old data over the `mysql_old` connection, so it also works when
 * the two databases live on different servers.
 */
class SyncOrderSaleTypeFromLegacy extends Command
{
    use ConfirmableTrait;

    protected $signature = 'orders:sync-sale-type
                            {--dry-run : Show what would change without writing}
                            {--force : Skip the production confirmation}';

    protected $description = 'Restore orders.sale_type (incl. referral variants) from the legacy invoices database';

    /** Legacy spelling (spaces/underscores/hyphens/case removed) => SaleTypeEnum value. */
    private const LEGACY_MAP = [
        'sales' => SaleTypeEnum::FRONT_SALE,
        'sale' => SaleTypeEnum::FRONT_SALE,
        'frontsale' => SaleTypeEnum::FRONT_SALE,
        'front' => SaleTypeEnum::FRONT_SALE,

        'upsell' => SaleTypeEnum::UP_SALE,
        'upsale' => SaleTypeEnum::UP_SALE,
        'up' => SaleTypeEnum::UP_SALE,

        'referral' => SaleTypeEnum::FRONT_SALE_REFERRAL,
        'referralsale' => SaleTypeEnum::FRONT_SALE_REFERRAL,
        'frontsalereferral' => SaleTypeEnum::FRONT_SALE_REFERRAL,

        'referralupsell' => SaleTypeEnum::UP_SALE_REFERRAL,
        'referralupsale' => SaleTypeEnum::UP_SALE_REFERRAL,
        'upsalereferral' => SaleTypeEnum::UP_SALE_REFERRAL,

        'downsell' => SaleTypeEnum::DOWN_SELL,
        'downsale' => SaleTypeEnum::DOWN_SELL,
    ];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if (! $dryRun && ! $this->confirmToProceed()) {
            return self::FAILURE;
        }

        // invoice id => order id, for every migrated invoice that has an order.
        $invoiceToOrder = DB::table('invoices')
            ->whereNotNull('order_id')
            ->whereNull('deleted_at')
            ->pluck('order_id', 'id');

        if ($invoiceToOrder->isEmpty()) {
            $this->warn('No invoices linked to an order — nothing to do.');

            return self::SUCCESS;
        }

        // Earliest legacy invoice per order decides the value.
        $firstByOrder = [];   // order id => ['invoice_id' => int, 'sale_type' => string]
        $unmapped = [];       // legacy value => count
        $missing = 0;

        foreach ($invoiceToOrder->keys()->chunk(500) as $ids) {
            $rows = DB::connection('mysql_old')
                ->table('invoices')
                ->whereIn('id', $ids->all())
                ->get(['id', 'sale_type']);

            $missing += $ids->count() - $rows->count();

            foreach ($rows as $row) {
                $orderId = $invoiceToOrder[$row->id];
                $current = $firstByOrder[$orderId]['invoice_id'] ?? null;

                if ($current === null || $row->id < $current) {
                    $firstByOrder[$orderId] = [
                        'invoice_id' => $row->id,
                        'sale_type' => $row->sale_type,
                    ];
                }
            }
        }

        // Group the orders by the value they should end up with.
        $ordersByValue = [];

        foreach ($firstByOrder as $orderId => $legacy) {
            $mapped = $this->mapLegacyValue($legacy['sale_type']);

            if ($mapped === null) {
                $key = $legacy['sale_type'] ?? '(null)';
                $unmapped[$key] = ($unmapped[$key] ?? 0) + 1;

                continue;
            }

            $ordersByValue[$mapped][] = $orderId;
        }

        $this->reportPlan($ordersByValue, $missing, $unmapped);

        if ($dryRun) {
            $this->info('Dry run — nothing was written.');

            return self::SUCCESS;
        }

        $updated = 0;

        DB::transaction(function () use ($ordersByValue, &$updated) {
            foreach ($ordersByValue as $value => $orderIds) {
                foreach (array_chunk($orderIds, 500) as $chunk) {
                    $updated += DB::table('orders')
                        ->whereIn('id', $chunk)
                        ->where(function ($q) use ($value) {
                            // Skip rows that already hold the right value.
                            $q->whereNull('sale_type')->orWhere('sale_type', '<>', $value);
                        })
                        ->update(['sale_type' => $value]);
                }
            }
        });

        $this->info("Done — {$updated} order(s) updated.");

        return self::SUCCESS;
    }

    /** Normalize a legacy spelling onto a SaleTypeEnum value, or null when unknown. */
    private function mapLegacyValue(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $key = preg_replace('/[\s_-]+/', '', strtolower(trim($value)));

        return $key === '' ? null : (self::LEGACY_MAP[$key] ?? null)?->value;
    }

    private function reportPlan(array $ordersByValue, int $missing, array $unmapped): void
    {
        $rows = [];

        foreach ($ordersByValue as $value => $orderIds) {
            $ids = array_chunk($orderIds, 500);
            $changing = 0;

            foreach ($ids as $chunk) {
                $changing += DB::table('orders')
                    ->whereIn('id', $chunk)
                    ->where(function ($q) use ($value) {
                        $q->whereNull('sale_type')->orWhere('sale_type', '<>', $value);
                    })
                    ->count();
            }

            $rows[] = [$value, count($orderIds), $changing];
        }

        $this->table(['Sale type', 'Orders matched', 'Will change'], $rows);

        if ($missing > 0) {
            $this->line("{$missing} invoice(s) had no row in the legacy database — left untouched (created after the migration).");
        }

        foreach ($unmapped as $value => $count) {
            $this->warn("Unmapped legacy value '{$value}' on {$count} order(s) — left untouched.");
        }
    }
}
