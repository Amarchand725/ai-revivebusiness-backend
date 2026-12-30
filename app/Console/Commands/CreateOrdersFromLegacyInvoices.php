<?php

namespace App\Console\Commands;

use App\Enum\BillingCycleEnum;
use App\Enum\OrderStatusEnum;
use App\Enum\SaleTypeEnum;
use App\Enum\SubscriptionStatusEnum;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Order;
use App\Models\Service;
use App\Models\Status;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * One-off backfill: walks existing invoices and builds the order (plus customer,
 * order services and totals) each one should hang off, reading sale type and
 * address from the legacy `mysql_old` connection.
 *
 * Was GET /create_order on DeveloperController — an unauthenticated web route.
 */
class CreateOrdersFromLegacyInvoices extends Command
{
    use ConfirmableTrait;

    // php artisan orders:create-from-legacy
    protected $signature = 'orders:create-from-legacy
                            {--force : Skip the confirmation prompt when running in production}';

    protected $description = 'Backfill orders from existing invoices, pulling sale type and address from the legacy database';

    public function handle(): int
    {
        if (! $this->confirmToProceed()) {
            return self::FAILURE;
        }

        $currencyId = Currency::where('name', 'USD')->value('id');

        $invoices = Invoice::with(['leadService.lead.services'])->get();

        if ($invoices->isEmpty()) {
            $this->info('No invoices to process.');

            return self::SUCCESS;
        }

        $created = 0;
        $existing = 0;
        $skipped = 0;

        $bar = $this->output->createProgressBar($invoices->count());
        $bar->start();

        foreach ($invoices as $invoice) {

            if (! $invoice->leadService || ! $invoice->leadService->lead) {
                $skipped++;
                $bar->advance();
                continue;
            }

            try {
                DB::transaction(function () use ($invoice, $currencyId, &$created, &$existing) {

                    $lead = $invoice->leadService->lead;

                    $customer = null;

                    if (in_array($invoice->status, ['paid', 'partial'])) {
                        $customer = $this->storeCustomer($lead);
                    }

                    $oldInvoice = DB::connection('mysql_old')
                        ->table('invoices')
                        ->where('id', $invoice->id)
                        ->first();

                    // Only a canonical SaleTypeEnum value is stored; anything else
                    // is left null rather than written as an off-enum string.
                    $saleType = SaleTypeEnum::tryFrom((string) $oldInvoice->sale_type)?->value;

                    $order = Order::firstOrCreate(
                        [
                            'lead_id' => $lead->id,
                        ],
                        [
                            'company_id'      => $lead->company_id,
                            'brand_id'        => $lead->brand_id,
                            'customer_id'     => $customer?->id,
                            'currency_id'     => $currencyId,
                            'account_id'      => $invoice->account_id,
                            'payment_type_id' => $invoice->payment_type_id,
                            'status'          => $invoice->status,
                            'sale_type'       => $saleType ?? null,
                            'zip'             => $oldInvoice->zip_code ?? null,
                            'state'           => $oldInvoice->state ?? null,
                            'address'         => $oldInvoice->address ?? null,
                        ]
                    );

                    $order->wasRecentlyCreated ? $created++ : $existing++;

                    // Update customer if order existed and customer was created
                    if ($customer && ! $order->customer_id) {
                        $order->update([
                            'customer_id' => $customer->id,
                        ]);
                    }

                    $this->syncServices($order, $lead);

                    $this->storeOrderInvoiceModel($order, $invoice);

                    $this->updateOrderTotals($order);

                    // if($order->status=='paid'){
                    //     $this->subscription($order);
                    // }
                });
            } catch (\Throwable $e) {
                $bar->finish();
                $this->newLine(2);
                $this->error("Failed on invoice #{$invoice->id}: {$e->getMessage()}");

                throw $e;
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $this->info("Orders created: {$created}");
        $this->line("Orders already present: {$existing}");
        $this->line("Invoices skipped (no lead service or lead): {$skipped}");

        return self::SUCCESS;
    }

    protected function updateOrderTotals(Order $order): void
    {
        $statuses = $order->invoices()->pluck('status');

        $totalAmount =  $order->orderServices()->sum('price');
        $totalPaidAmount = $order->invoices()->sum('amount');

        if ($statuses->isNotEmpty() && $statuses->every(fn ($status) => $status === 'paid') && $totalPaidAmount >= $totalAmount) {
            $status = OrderStatusEnum::PAID->value;
        } elseif ($statuses->isNotEmpty() && $statuses->every(fn ($status) => $status === 'paid') && $totalPaidAmount > 0 && $totalPaidAmount < $totalAmount) {
            $status = OrderStatusEnum::PARTIAL->value;
        } else {
            $status = OrderStatusEnum::UNPAID->value;
        }

        $order->update([
            'amount' => $totalAmount,
            'status' => $status,
        ]);
    }

    protected function storeCustomer(Lead $lead): Customer
    {
        $plainPassword = Str::random(10);

        $statusId = Status::where('model', 'Customer')
            ->where('name', 'active')
            ->value('id');

        if (! empty($lead->email)) {
            $model = Customer::where('email', $lead->email)->first();
        } else {
            $model = Customer::where('lead_id', $lead->id)->first();
        }

        if (! $model) {

            $email = $lead->email ?: fake()->unique()->safeEmail();

            $model = new Customer();
            $model->status_id = $statusId;
            $model->lead_id = $lead->id;
            $model->name = $lead->name;
            $model->username = Str::slug($lead->name) . '-' . uniqid();
            $model->email = $email;
            $model->phone = $lead->phone;
            $model->password = Hash::make($plainPassword);
            $model->save();

            $model->syncRoles(['customer']);

            // Mail code...
            // $company = Company::where('name', config('app.company'))->first();

            // if (!empty($model->email)) {
            //     // Welcome email
            //     Mail::to($model->email)
            //         ->queue(new CustomerWelcomeEmail($model, $company));
            //     Log::info("Customer welcome email queued for {$model->email}");

            //     // Credentials email
            //     Mail::to($model->email)
            //         ->queue(new CustomerCredentialEmail($model, $plainPassword));
            //     Log::info("Customer credentials email queued for {$model->email}");
            // }
        }

        return $model;
    }

    protected function syncServices(Order $order, Lead $lead): void
    {
        $serviceIds = $lead->services()->pluck('service_id')->all();

        $recurringServiceIds = Service::whereIn('id', $serviceIds)
            ->where('is_recurring', true)
            ->pluck('id')
            ->all();

        $keep = $serviceIds ?: [0];

        $order->orderServices()->whereNotIn('service_id', $keep)->forceDelete();
        $order->subscriptions()->whereNotIn('service_id', $keep)->forceDelete();

        foreach ($lead->services as $leadService) {
            $isRecurring = in_array($leadService->service_id, $recurringServiceIds);

            $order->orderServices()->updateOrCreate(
                [
                    'service_id' => $leadService['id'],
                ],
                [
                    'price' => $leadService['external_charges'],
                    'is_recurring' => $isRecurring,
                ]
            );

            if (! $isRecurring) {
                $order->subscriptions()
                    ->where('service_id', $leadService['id'])
                    ->forceDelete();
            }
        }
    }

    protected function storeOrderInvoiceModel(Order $order, Invoice $invoicePayload): Invoice
    {
        $oldInvoice = DB::connection('mysql_old')
            ->table('invoices')
            ->where('id', $invoicePayload->id)
            ->first();

        if ($invoicePayload->status == 'partial') {
            $invoicePayload->status = 'paid';
        }

        $amount = $oldInvoice->paid_amount;
        if ($oldInvoice->paid_amount == 0) {
            $amount = $oldInvoice->total_amount;
        }

        $invoicePayload->order_id = $order->id;
        $invoicePayload->company_id = $order->company_id;
        $invoicePayload->brand_id = $order->brand_id;
        $invoicePayload->amount = $amount;
        $invoicePayload->usd_amount = $amount;
        $invoicePayload->note = $oldInvoice->description;
        $invoicePayload->save();

        return $invoicePayload;
    }

    protected function subscription(Order $order): void
    {
        $lead = $order->lead;

        foreach ($order->orderServices as $service) {
            $subscription = $order->subscriptions()->firstOrNew(['service_id' => $service->id]);
            $billingCycle = BillingCycleEnum::YEARLY->value;
            $subscription->fill([
                'payment_account_id' => $lead->firstInvoice()->account_id ?? $subscription->payment_account_id,
                'billing_cycle' => $billingCycle,
                'price' => $service['external_charges'],
            ]);
            if (! $subscription->exists) {
                $subscription->status = SubscriptionStatusEnum::PENDING->value;
            }
            $subscription->save();
        }
    }
}
