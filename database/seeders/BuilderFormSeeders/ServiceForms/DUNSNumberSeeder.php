<?php

namespace Database\Seeders\BuilderFormSeeders\ServiceForms;

use App\Builders\ServiceFormBuilder;
use App\Models\Service;
use Illuminate\Database\Seeder;

class DUNSNumberSeeder extends Seeder
{
    public function run(): void
    {
        $service = Service::where('name', 'DUNS Number')->firstOrFail();

        ServiceFormBuilder::service($service)

            ->title(
                title: 'DUNS Number',
                description: 'DUNS Number registration application form.'
            )

            /*
            |--------------------------------------------------------------------------
            | Business Information
            |--------------------------------------------------------------------------
            */

            ->section('Business Information')

                ->text('Legal Business Name', [
                    'required' => true,
                    'help_text' => 'Enter the legal registered business name.',
                ])

                ->text('EIN', [
                    'required' => true,
                ])

                ->text('Business Address', [
                    'required' => true,
                ])

                ->phone('Business Phone', [
                    'required' => true,
                ])

                ->url('Business Website')

                ->number('Number of Employees', [
                    'required' => true,
                ])

                ->text('Industry', [
                    'required' => true,
                ])

                ->number('Annual Revenue', [
                    'required' => true,
                    'placeholder' => 'Annual Revenue',
                    'help_text' => 'Enter the estimated annual revenue.',
                ])

            ->finish();
    }
}