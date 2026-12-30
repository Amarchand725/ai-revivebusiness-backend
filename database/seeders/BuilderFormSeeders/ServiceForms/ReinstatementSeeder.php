<?php

namespace Database\Seeders\BuilderFormSeeders\ServiceForms;

use App\Builders\ServiceFormBuilder;
use App\Models\Service;
use Illuminate\Database\Seeder;

class ReinstatementSeeder extends Seeder
{
    public function run(): void
    {
        $service = Service::where('name', 'Reinstatement')->firstOrFail();

        ServiceFormBuilder::service($service)

            ->title(
                title: 'Reinstatement',
                description: 'Business reinstatement application form.'
            )

            /*
            |--------------------------------------------------------------------------
            | Business Information
            |--------------------------------------------------------------------------
            */

            ->section('Business Information')

                ->text('Business Name', [
                    'required' => true,
                    'help_text' => 'Enter the registered business name.',
                ])

                ->text('State', [
                    'required' => true,
                ])

                ->text('Entity Number', [
                    'required' => true,
                ])

                ->text('EIN')

                ->textarea('Reason for Dissolution', [
                    'required' => true,
                ])

                ->radio(
                    'Missing Annual Reports?',
                    [
                        'Yes',
                        'No',
                    ],
                    [
                        'required' => true,
                    ]
                )

                ->radio(
                    'Outstanding Fees?',
                    [
                        'Yes',
                        'No',
                    ],
                    [
                        'required' => true,
                    ]
                )

            /*
            |--------------------------------------------------------------------------
            | Required Documents
            |--------------------------------------------------------------------------
            */

            ->section('Required Documents')

                ->file('Previous Certificate', [
                    'required' => true,
                    'help_text' => 'Upload the previous certificate if available.',
                ])

            ->finish();
    }
}