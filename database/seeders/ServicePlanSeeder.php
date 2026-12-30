<?php

namespace Database\Seeders;

use App\Models\ServicePlan;
use App\Models\Status;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ServicePlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Starter',
                'price' => 0.00,
                'description' => 'Basic service plan suitable for getting started.',
            ],
            [
                'name' => 'Essential',
                'price' => 0.00,
                'description' => 'Essential service plan with additional features and benefits.',
            ],
            [
                'name' => 'Premium',
                'price' => 0.00,
                'description' => 'Premium service plan with the complete set of features and benefits.',
            ],
        ];

        $statusId = Status::where('model', 'ServicePlan')->where('name', 'Active')->value('id');

        foreach ($plans as $plan) {
            ServicePlan::updateOrCreate(
                [
                    'name' => $plan['name'],
                ],
                [
                    'status_id' => $statusId,
                    'price' => $plan['price'],
                    'description' => $plan['description'],
                ]
            );
        }
    }
}
