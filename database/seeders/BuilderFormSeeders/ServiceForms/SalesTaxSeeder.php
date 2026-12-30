<?php

namespace Database\Seeders\BuilderFormSeeders\ServiceForms;

use App\Builders\ServiceFormBuilder;
use App\Models\Service;
use Illuminate\Database\Seeder;

class SalesTaxSeeder extends Seeder
{
    public function run(): void
    {
        $service = Service::where('name', 'Sales Tax')->firstOrFail();

        ServiceFormBuilder::service($service)

            ->title(
                title: 'Sales Tax',
                description: 'Sales tax form for collecting business sales information and required tax details.'
            )

            /*
            |--------------------------------------------------------------------------
            | Sales Tax Information
            |--------------------------------------------------------------------------
            */

            ->section('Sales Tax Information')

                ->text('Business Name', [
                    'required' => true,
                ])

                ->text('EIN', [
                    'required' => true,
                ])

                ->text('State', [
                    'required' => true,
                ])

                ->text('Tax Period', [
                    'required' => true,
                ])

                ->number('Sales Amount', [
                    'required' => true,
                ])

                ->number('Tax Collected', [
                    'required' => true,
                ])

                ->number('Marketplace Sales')

                ->file('Exemption Certificates')

            ->finish();
    }
}