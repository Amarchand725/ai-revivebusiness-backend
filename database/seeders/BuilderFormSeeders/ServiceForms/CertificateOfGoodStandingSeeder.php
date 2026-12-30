<?php

namespace Database\Seeders\BuilderFormSeeders\ServiceForms;

use App\Builders\ServiceFormBuilder;
use App\Models\Service;
use Illuminate\Database\Seeder;

class CertificateOfGoodStandingSeeder extends Seeder
{
    public function run(): void
    {
        $service = Service::where('name', 'Certificate of Good Standing')->firstOrFail();

        ServiceFormBuilder::service($service)

            ->title(
                title: 'Certificate of Good Standing',
                description: 'Certificate of Good Standing request form.'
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

                ->radio(
                    'Delivery Method',
                    [
                        'PDF',
                        'Hard Copy',
                    ],
                    [
                        'required' => true,
                    ]
                )

            ->finish();
    }
}