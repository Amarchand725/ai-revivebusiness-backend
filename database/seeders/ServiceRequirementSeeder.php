<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\ServiceRequirement;
use Illuminate\Database\Seeder;

class ServiceRequirementSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $serviceRequirements = [
            [
                'name' => 'Valid government-issued photo ID for each owner (passport or driver license)',
                'description' => 'Valid government-issued photo ID for each owner (passport or driver license)',
            ],
            [
                'name' => 'Two to three preferred business name options',
                'description' => 'Two to three preferred business name options',
            ],
            [
                'name' => 'US business address or registered agent consent',
                'description' => 'US business address or registered agent consent.',
            ],
            [
                'name' => 'Owner contact information and citizenship/residency status',
                'description' => 'Owner contact information and citizenship/residency status',
            ],
        ];

        $services = Service::all();

        foreach ($services as $service) {
            foreach ($serviceRequirements as $requirement) {
                ServiceRequirement::updateOrCreate(
                    [
                        'service_id' => $service->id,
                        'name' => $requirement['name'],
                    ],
                    [
                        'description' => $requirement['description'],
                    ]
                );
            }
        }
    }
}
