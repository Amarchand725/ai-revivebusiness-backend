<?php

namespace Database\Seeders\BuilderFormSeeders\ServiceForms;

use App\Builders\ServiceFormBuilder;
use App\Models\Service;
use Illuminate\Database\Seeder;

class PersonalTaxReturnSeeder extends Seeder
{
    public function run(): void
    {
        $service = Service::where('name', 'Personal Tax Return Filing')->firstOrFail();

        ServiceFormBuilder::service($service)

            ->title(
                title: 'Personal Tax Return Filing',
                description: 'Personal tax return filing form for collecting taxpayer information, income details, deductions, and required documents.'
            )

            /*
            |--------------------------------------------------------------------------
            | Personal Information
            |--------------------------------------------------------------------------
            */

            ->section('Personal Information')

                ->select('Filing Status', [
                    'Single',
                    'Married Filing Jointly',
                    'Married Filing Separately',
                    'Head of Household',
                    'Qualifying Widow(er)',
                ], [
                    'required' => true,
                ])

                ->text('SSN/ITIN', [
                    'required' => true,
                ])

                ->date('DOB', [
                    'required' => true,
                ])

                ->text('Occupation', [
                    'required' => true,
                ])

                ->text('Employer')

            /*
            |--------------------------------------------------------------------------
            | Income
            |--------------------------------------------------------------------------
            */

            ->section('Income')

                ->file('W2')

                ->file('1099')

                ->number('Interest Income')

                ->number('Rental Income')

                ->number('Capital Gains')

                ->number('Foreign Income')

            /*
            |--------------------------------------------------------------------------
            | Deductions
            |--------------------------------------------------------------------------
            */

            ->section('Deductions')

                ->number('Mortgage')

                ->number('Donations')

                ->number('Education')

                ->number('Medical')

            /*
            |--------------------------------------------------------------------------
            | Uploads
            |--------------------------------------------------------------------------
            */

            ->section('Uploads')

                ->file('W2')

                ->file('1099')

                ->file('Previous Return')

            ->finish();
    }
}