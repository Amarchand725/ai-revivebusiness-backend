<?php

namespace Database\Seeders\BuilderFormSeeders\ServiceForms;

use App\Builders\ServiceFormBuilder;
use App\Models\Service;
use Illuminate\Database\Seeder;

class AnnualReportSeeder extends Seeder
{
    public function run(): void
    {
        $service = Service::where('name', 'Annual Report Filing')->firstOrFail();

        ServiceFormBuilder::service($service)

            ->title(
                title: 'Annual Report Filing',
                description: 'Annual report filing information.'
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

                ->number('Filing Year', [
                    'required' => true,
                    'placeholder' => '2026',
                ])

                ->text('Entity Number', [
                    'required' => true,
                ])

                ->text('EIN')

                ->text('Registered Agent')

                ->text('Business Address')

            /*
            |--------------------------------------------------------------------------
            | Officer Information
            |--------------------------------------------------------------------------
            */

            ->section('Officer Information')

                ->text('Officer Full Name', [
                    'required' => true,
                ])

                ->text('Officer Title', [
                    'required' => true,
                ])

                ->email('Officer Email')

                ->phone('Officer Phone')

                ->text('Officer Address')

            ->finish();
    }
}