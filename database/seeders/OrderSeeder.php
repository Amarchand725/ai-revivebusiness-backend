<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Company;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\PaymentType;
use App\Models\Service;
use App\Repositories\Contracts\OrderRepositoryContract;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (
            !Lead::exists() ||
            !Customer::exists() ||
            !Company::exists() ||
            !Currency::exists() ||
            !Brand::exists() ||
            !PaymentType::exists() ||
            !Service::exists()
        ) {
            $this->command->warn('Required records are missing. OrderSeeder skipped.');

            return;
        }

        $repository = app(OrderRepositoryContract::class);

        for ($i = 1; $i <= 5; $i++) {

            $paymentTypeId = PaymentType::whereRaw('LOWER(name) != ?', ['card'])
                ->inRandomOrder()
                ->value('id') ?? PaymentType::inRandomOrder()->value('id');

            try {
                $repository->storeModel([
                    'lead_id' => Lead::inRandomOrder()->value('id'),
                    'customer_id' => Customer::inRandomOrder()->value('id'),
                    'company_id' => Company::inRandomOrder()->value('id'),
                    'currency_id' => Currency::inRandomOrder()->value('id'),
                    'brand_id' => Brand::inRandomOrder()->value('id'),
                    'payment_type_id' => $paymentTypeId,

                    'services' => Service::inRandomOrder()
                        ->take(rand(1, 4))
                        ->get()
                        ->map(fn ($service) => [
                            'id' => $service->id,
                            'price' => $service->external_charges,
                            'billing_cycle' => $service->billing_cycle,
                        ])
                        ->values()
                        ->toArray(),
                ], false);
            } catch (\Throwable $e) {
                $this->command->error("Order {$i} failed: {$e->getMessage()}");
            }
        }

        $this->command->info('Orders seeded successfully.');
    }
}