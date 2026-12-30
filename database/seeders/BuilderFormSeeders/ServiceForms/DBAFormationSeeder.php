<?php

namespace Database\Seeders\BuilderFormSeeders\ServiceForms;

use App\Builders\ServiceFormBuilder;
use App\Models\Service;
use Illuminate\Database\Seeder;

class DBAFormationSeeder extends Seeder
{
    public function run(): void
    {
        $service = Service::where('name', 'DBA Formation')->firstOrFail();

        ServiceFormBuilder::service($service)

            ->title(
                title: 'DBA Formation',
                description: 'Doing Business As (DBA) registration form.'
            )

            /*
            |--------------------------------------------------------------------------
            | Business Information
            |--------------------------------------------------------------------------
            */

            ->section('Business Information')

                ->text('Existing Business Name', [
                    'required' => true,
                    'help_text' => 'Enter your current registered business name.',
                ])

                ->text('Desired DBA Name', [
                    'required' => true,
                    'help_text' => 'Enter the DBA name you want to register.',
                ])

                ->text('State', [
                    'required' => true,
                ])

                ->text('County', [
                    'required' => true,
                ])

                ->text('Business Address', [
                    'required' => true,
                ])

                ->text('EIN')

                ->date('Start Date', [
                    'required' => true,
                ])

            ->finish();
    }
}