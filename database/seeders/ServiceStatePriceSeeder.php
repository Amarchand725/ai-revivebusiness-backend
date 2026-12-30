<?php

namespace Database\Seeders;

use App\Models\Currency;
use App\Models\Service;
use App\Models\ServicePlan;
use App\Models\ServiceStatePrice;
use App\Models\State;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ServiceStatePriceSeeder extends Seeder
{
    /**
     * Default package prices in USD.
     */
    private array $packagePrices = [
        'Starter' => 149.00,
        'Essential' => 249.00,
        'Premium' => 349.00,
    ];

    /**
     * All 50 United States.
     *
     * These names must match the State.name column.
     */
    private array $stateNames = [
        'Alabama',
        'Alaska',
        'Arizona',
        'Arkansas',
        'California',
        'Colorado',
        'Connecticut',
        'Delaware',
        'Florida',
        'Georgia',
        'Hawaii',
        'Idaho',
        'Illinois',
        'Indiana',
        'Iowa',
        'Kansas',
        'Kentucky',
        'Louisiana',
        'Maine',
        'Maryland',
        'Massachusetts',
        'Michigan',
        'Minnesota',
        'Mississippi',
        'Missouri',
        'Montana',
        'Nebraska',
        'Nevada',
        'New Hampshire',
        'New Jersey',
        'New Mexico',
        'New York',
        'North Carolina',
        'North Dakota',
        'Ohio',
        'Oklahoma',
        'Oregon',
        'Pennsylvania',
        'Rhode Island',
        'South Carolina',
        'South Dakota',
        'Tennessee',
        'Texas',
        'Utah',
        'Vermont',
        'Virginia',
        'Washington',
        'West Virginia',
        'Wisconsin',
        'Wyoming',
    ];

    /**
     * Optional government fee overrides.
     *
     * Add verified fees here when available:
     *
     * 'LLC' => [
     *     'California' => 70.00,
     *     'Texas' => 300.00,
     * ],
     *
     * Unspecified fees remain 0.00 as placeholders.
     * Do not use placeholder fees for customer billing.
     */
    private array $governmentFees = [
        // 'LLC' => [
        //     'California' => 70.00,
        //     'Texas' => 300.00,
        // ],
    ];

    public function run(): void
    {
        $currencyId = Currency::where('name', 'USD')
            ->value('id');

        if (!$currencyId) {
            $this->command->error(
                'USD currency not found. Seed currencies first.'
            );

            return;
        }

        $plans = ServicePlan::whereIn(
            'name',
            array_keys($this->packagePrices)
        )->get()->keyBy('name');

        $missingPlans = array_diff(
            array_keys($this->packagePrices),
            $plans->keys()->all()
        );

        if (!empty($missingPlans)) {
            $this->command->warn(
                'Missing service plans: ' .
                implode(', ', $missingPlans)
            );

            return;
        }

        // Fetch every service, including newly added services.
        $services = Service::query()->get(['id', 'name']);

        if ($services->isEmpty()) {
            $this->command->warn(
                'No services found. Seed services first.'
            );

            return;
        }

        // Match the requested 50 states by name.
        $states = State::whereIn('name', $this->stateNames)
            ->get(['id', 'name'])
            ->keyBy('name');

        $missingStates = array_values(array_diff(
            $this->stateNames,
            $states->keys()->all()
        ));

        if (!empty($missingStates)) {
            $this->command->warn(
                'Missing states: ' . implode(', ', $missingStates)
            );

            $this->command->warn(
                'Seed or correct these states before running again.'
            );

            return;
        }

        $createdOrUpdated = 0;

        DB::transaction(function () use (
            $plans,
            $services,
            $states,
            $currencyId,
            &$createdOrUpdated
        ) {
            foreach ($plans as $planName => $plan) {
                $packagePrice = $this->packagePrices[$planName];

                foreach ($services as $service) {
                    foreach ($this->stateNames as $stateName) {
                        $state = $states->get($stateName);

                        $governmentFee = $this->governmentFees
                            [$service->name][$stateName] ?? 100.00;

                        ServiceStatePrice::updateOrCreate(
                            [
                                'service_plan_id' => $plan->id,
                                'service_id' => $service->id,
                                'state_id' => $state->id,
                            ],
                            [
                                'currency_id' => $currencyId,
                                'price' => $packagePrice,
                                'government_fee' => $governmentFee,
                            ]
                        );

                        $createdOrUpdated++;
                    }
                }
            }
        });

        $this->command->info(
            "Service state prices seeded successfully. " .
            "{$createdOrUpdated} records created or updated."
        );

        $this->command->info(
            "Services: {$services->count()} | " .
            "Plans: {$plans->count()} | " .
            "States: " . count($this->stateNames)
        );
    }
}
