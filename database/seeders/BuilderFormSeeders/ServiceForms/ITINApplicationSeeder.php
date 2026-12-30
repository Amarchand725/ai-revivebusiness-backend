<?php

namespace Database\Seeders\BuilderFormSeeders\ServiceForms;

use App\Builders\ServiceFormBuilder;
use App\Models\Service;
use Illuminate\Database\Seeder;

class ITINApplicationSeeder extends Seeder
{
    public function run(): void
    {
        $service = Service::where('name', 'ITIN Application')->firstOrFail();

        ServiceFormBuilder::service($service)

            ->title(
                title: 'ITIN Application',
                description: 'ITIN application form for collecting applicant information and required documents.'
            )

            /*
            |--------------------------------------------------------------------------
            | Applicant Information
            |--------------------------------------------------------------------------
            */

            ->section('Applicant Information')

                ->text('First Name', [
                    'required' => true,
                ])

                ->text('Last Name', [
                    'required' => true,
                ])

                ->date('DOB', [
                    'required' => true,
                ])

                ->text('Country of Birth', [
                    'required' => true,
                ])

                ->text('Passport Number', [
                    'required' => true,
                ])

                ->select('Visa Type', [
                    'B1/B2 Visa',
                    'F1 Visa',
                    'H1B Visa',
                    'Other',
                ], [
                    'required' => true,
                ])

                ->textarea('Foreign Address', [
                    'required' => true,
                ])

                ->textarea('US Address')

                ->textarea('Reason for ITIN', [
                    'required' => true,
                ])

                ->number('Tax Year', [
                    'required' => true,
                ])

            /*
            |--------------------------------------------------------------------------
            | Uploads
            |--------------------------------------------------------------------------
            */

            ->section('Uploads')

                ->file('Passport', [
                    'required' => true,
                ])

                ->file('Visa')

                ->file('Tax Return')

            ->finish();
    }
}