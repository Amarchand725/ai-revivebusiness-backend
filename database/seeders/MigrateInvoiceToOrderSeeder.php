<?php

namespace Database\Seeders;

use App\Enum\BillingCycleEnum;
use App\Enum\SaleTypeEnum;
use App\Enum\SubscriptionStatusEnum;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Order;
use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Migrate the OLD data model into the NEW order model.
 *
 *   OLD:  lead -> invoices,  invoice -> lead_services (services)
 *   NEW:  ONE order per lead -> order_services + invoices + subscriptions (+ customer)
 *
 * Per lead:
 *  - one Order (amount = sum of all the lead's invoices' total_amount)
 *  - a Customer created from the lead (linked to the order)
 *  - order_services = the lead's services (deduped, amount summed); recurring
 *    services also get a subscription
 *  - each OLD invoice becomes a NEW invoice:
 *      paid/partial -> amount = usd_amount = paid_amount, status paid
 *      unpaid       -> amount = due_amount,               status unpaid
 *
 * Idempotent: new invoices keep the old invoice uuid, so re-runs skip leads that
 * are already migrated. Reads from `mysql_old`, writes to the default connection.
 */
class MigrateInvoiceToOrderSeeder extends Seeder
{
    protected int $migrated = 0;

    protected int $skipped = 0;

    protected int $failed = 0;

    public function run(): void
    {
        $old = DB::connection('mysql_old');

        $old->table('leads')
            ->whereNull('deleted_at')
            ->whereIn('id', $old->table('invoices')->whereNull('deleted_at')->distinct()->pluck('lead_id'))
            ->orderBy('id')
            ->chunkById(200, function ($leads) use ($old) {
                foreach ($leads as $oldLead) {
                    $this->migrateLead($old, $oldLead);
                }
            });

        $this->command?->info("Migration done — migrated: {$this->migrated}, skipped: {$this->skipped}, failed: {$this->failed}");
    }

    protected function migrateLead($old, object $oldLead): void
    {
        $lead = Lead::find($oldLead->id);
        if (! $lead) {
            $this->skipped++;

            return;
        }

        $oldInvoices = $old->table('invoices')
            ->where('lead_id', $oldLead->id)
            ->whereNull('deleted_at')
            ->get();

        if ($oldInvoices->isEmpty()) {
            $this->skipped++;

            return;
        }

        // Idempotency — a lead is already migrated once its invoices are
        // order-linked. (Old invoices imported into this DB still have a null
        // order_id, so they must NOT count as migrated.)
        if (Invoice::whereIn('uuid', $oldInvoices->pluck('uuid'))->whereNotNull('order_id')->exists()) {
            $this->skipped++;

            return;
        }

        // The lead's services (across all its invoices), deduped by service and summed.
        $oldServices = $old->table('lead_services')
            ->where('lead_id', $oldLead->id)
            ->whereNull('deleted_at')
            ->get();

        $existingServiceIds = Service::whereIn('id', $oldServices->pluck('service_id')->filter()->unique())
            ->pluck('id')
            ->all();
        $recurringServiceIds = Service::whereIn('id', $existingServiceIds)
            ->where('is_recurring', true)
            ->pluck('id')
            ->all();

        $servicePrices = $oldServices
            ->filter(fn ($s) => in_array($s->service_id, $existingServiceIds))
            ->groupBy('service_id')
            ->map(fn ($rows) => (float) $rows->sum('amount'));

        // A reference invoice supplies the order's currency/account/payment type.
        $ref = $oldInvoices->first();
        $orderAmount = (float) $oldInvoices->sum('total_amount');
        $orderStatus = $this->deriveOrderStatus($oldInvoices->pluck('status'));

        try {
            DB::transaction(function () use ($lead, $oldInvoices, $servicePrices, $recurringServiceIds, $ref, $orderAmount, $orderStatus) {
                // 1. Order (one per lead)
                $order = Order::create([
                    'lead_id' => $lead->id,
                    'brand_id' => $lead->brand_id,
                    'company_id' => $lead->company_id,
                    'currency_id' => $ref->currency_id,
                    'account_id' => $ref->account_id,
                    'payment_type_id' => $ref->payment_type_id,
                    'amount' => $orderAmount,
                    'status' => $orderStatus,
                    // Only a canonical SaleTypeEnum value is stored.
                    'sale_type' => SaleTypeEnum::tryFrom((string) $ref->sale_type)?->value,
                    'address' => $ref->address ?: $lead->address,
                    'state' => $ref->state,
                    'zip' => $ref->zip_code,
                ]);
                $this->preserveMeta($order, $ref);

                // 2. Customer from the lead (linked to the order)
                if ($customer = $this->customerFromLead($lead)) {
                    $order->forceFill(['customer_id' => $customer->id])->saveQuietly();
                }

                // 3. Line items + subscriptions (recurring only)
                $isPaidOrder = in_array($orderStatus, ['paid', 'partial']);
                foreach ($servicePrices as $serviceId => $price) {
                    $isRecurring = in_array($serviceId, $recurringServiceIds);

                    $order->orderServices()->create([
                        'service_id' => $serviceId,
                        'price' => $price,
                        'is_recurring' => $isRecurring,
                    ]);

                    if ($isRecurring) {
                        $order->subscriptions()->create([
                            'service_id' => $serviceId,
                            'payment_account_id' => $ref->account_id,
                            'billing_cycle' => BillingCycleEnum::YEARLY->value,
                            'price' => $price,
                            'start_date' => $ref->created_at,
                            'status' => $isPaidOrder
                                ? SubscriptionStatusEnum::ACTIVE->value
                                : SubscriptionStatusEnum::PENDING->value,
                        ]);
                    }
                }

                // 4. One invoice per old invoice (paid/due amount rule). If the old
                // invoice was imported into this DB it is converted in place;
                // otherwise a fresh one is created — both keep the old uuid.
                foreach ($oldInvoices as $oi) {
                    if ($oi->status === 'unpaid') {
                        $amount = (float) ($oi->due_amount ?: $oi->total_amount);
                        $usdAmount = null;
                        $status = 'unpaid';
                    } else { // paid or partial → the paid portion becomes a paid invoice
                        $amount = (float) ($oi->paid_amount ?: $oi->total_amount);
                        $usdAmount = $amount;
                        $status = 'paid';
                    }

                    $invoice = Invoice::firstOrNew(['uuid' => $oi->uuid]);
                    $invoice->forceFill([
                        'order_id' => $order->id,
                        'currency_id' => $oi->currency_id,
                        'account_id' => $oi->account_id,
                        'company_id' => $lead->company_id,
                        'brand_id' => $lead->brand_id,
                        'payment_type_id' => $oi->payment_type_id,
                        'note' => $oi->description,
                        'amount' => $amount,
                        'usd_amount' => $usdAmount,
                        'status' => $status,
                        'author_id' => $oi->author_id,
                        'created_at' => $oi->created_at,
                        'updated_at' => $oi->updated_at,
                    ]);
                    $invoice->timestamps = false;
                    $invoice->saveQuietly();
                }
            });

            $this->migrated++;
        } catch (\Throwable $e) {
            $this->failed++;
            $this->command?->warn("Lead #{$oldLead->id} failed: {$e->getMessage()}");
        }
    }

    /**
     * Create (or reuse by email) a customer from the lead. Leads without an email
     * get a unique mailinator address derived from their name.
     */
    protected function customerFromLead(Lead $lead): ?Customer
    {
        $email = $lead->email ?: $this->mailinatorEmail($lead);

        return Customer::firstOrCreate(
            ['email' => $email],
            [
                'lead_id' => $lead->id,
                'name' => $lead->name ?? '',
                'phone' => $lead->phone,
                // Migrated customer — random password (hashed via model cast).
                'password' => Str::random(32),
            ]
        );
    }

    /**
     * Build a unique mailinator email from the lead's name (id keeps it unique).
     */
    protected function mailinatorEmail(Lead $lead): string
    {
        $slug = Str::slug($lead->name ?? '') ?: 'customer';

        return "{$slug}.{$lead->id}@mailinator.com";
    }

    /**
     * All paid -> paid; some paid/partial -> partial; otherwise unpaid.
     */
    protected function deriveOrderStatus($statuses): string
    {
        if ($statuses->every(fn ($s) => $s === 'paid')) {
            return 'paid';
        }

        if ($statuses->contains(fn ($s) => in_array($s, ['paid', 'partial']))) {
            return 'partial';
        }

        return 'unpaid';
    }

    /**
     * Preserve the old record's timestamps/author without re-triggering model
     * events or bumping updated_at.
     */
    protected function preserveMeta($model, object $old): void
    {
        $model->forceFill([
            'author_id' => $old->author_id,
            'created_at' => $old->created_at,
            'updated_at' => $old->updated_at,
        ]);
        $model->timestamps = false;
        $model->saveQuietly();
    }
}
