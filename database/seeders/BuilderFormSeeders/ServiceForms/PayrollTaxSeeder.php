<?php

namespace Database\Seeders\BuilderFormSeeders\ServiceForms;

use App\Builders\ServiceFormBuilder;
use App\Models\Service;
use Illuminate\Database\Seeder;

class PayrollTaxSeeder extends Seeder
{
    public function run(): void
    {
        $service = Service::where('name', 'Payroll Tax')->firstOrFail();

        ServiceFormBuilder::service($service)

            ->title(
                title: 'Payroll Tax',
                description: 'Payroll tax form for collecting business payroll information and required payroll documents.'
            )

            /*
            |--------------------------------------------------------------------------
            | Payroll Information
            |--------------------------------------------------------------------------
            */

            ->section('Payroll Information')

                ->text('Business Name', [
                    'required' => true,
                ])

                ->text('EIN', [
                    'required' => true,
                ])

                ->select('Payroll Frequency', [
                    'Weekly',
                    'Biweekly',
                    'Semi Monthly',
                    'Monthly',
                ], [
                    'required' => true,
                ])

                ->number('Number of Employees', [
                    'required' => true,
                ])

                ->text('Payroll Period', [
                    'required' => true,
                ])

                ->number('Federal Tax')

                ->number('State Tax')

            /*
            |--------------------------------------------------------------------------
            | Uploads
            |--------------------------------------------------------------------------
            */

            ->section('Uploads')

                ->file('Payroll Reports', [
                    'required' => true,
                ])

            ->finish();
    }
}