<?php

namespace Database\Seeders\BuilderFormSeeders\ServiceForms;

use App\Builders\ServiceFormBuilder;
use App\Models\Service;
use Illuminate\Database\Seeder;

class BusinessTaxReturnSeeder extends Seeder
{
    public function run(): void
    {
        $service = Service::where('name', 'Business Tax Return Filing')->firstOrFail();

        ServiceFormBuilder::service($service)

            ->title(
                title: 'Business Tax Return Filing',
                description: 'Business tax return filing form for collecting business details, financial information, and required documents.'
            )

            /*
            |--------------------------------------------------------------------------
            | Business Details
            |--------------------------------------------------------------------------
            */

            ->section('Business Details')

                ->text('Business Name', [
                    'required' => true,
                ])

                ->text('EIN', [
                    'required' => true,
                ])

                ->number('Tax Year', [
                    'required' => true,
                ])

                ->select('Business Type', [
                    'LLC',
                    'Corporation',
                    'S Corporation',
                    'Partnership',
                    'Sole Proprietorship',
                ], [
                    'required' => true,
                ])

                ->number('Gross Revenue', [
                    'required' => true,
                ])

                ->number('Expenses')

                ->number('Payroll')

                ->number('Inventory')

                ->number('Assets')

                ->file('Previous Tax Return')

            /*
            |--------------------------------------------------------------------------
            | Uploads
            |--------------------------------------------------------------------------
            */

            ->section('Uploads')

                ->file('Profit & Loss')

                ->file('Balance Sheet')

                ->file('Bank Statements')

            ->finish();
    }
}