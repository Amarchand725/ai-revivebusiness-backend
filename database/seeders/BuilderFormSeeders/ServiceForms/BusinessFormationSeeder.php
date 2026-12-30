<?php

namespace Database\Seeders\BuilderFormSeeders\ServiceForms;

use App\Builders\ServiceFormBuilder;
use App\Models\Service;
use Illuminate\Database\Seeder;

class BusinessFormationSeeder extends Seeder
{
    public function run(): void
    {
        $service = Service::where('name', 'Business Formation')->firstOrFail();

        ServiceFormBuilder::service($service)

            ->title(
                title: 'Business Formation',
                description: 'Business formation application form.'
            )

            /*
            |--------------------------------------------------------------------------
            | Company Information
            |--------------------------------------------------------------------------
            */

            ->section('Company Information')

            ->text('Business Name Choice 1', [
                'required' => true,
            ])

            ->text('Business Name Choice 2')

            ->text('Business Name Choice 3')

            ->select(
                'Business Type',
                [
                    'LLC',
                    'C-Corp',
                    'S-Corp',
                    'Non-Profit',
                    'Partnership',
                ],
                [
                    'required' => true,
                ]
            )

            ->text('State of Registration', [
                'required' => true,
            ])

            ->radio(
                'Registered Agent Required',
                [
                    'Yes',
                    'No',
                ]
            )

            ->text('Business Address')

            ->text('Mailing Address')

            ->text('Principal Business Activity')

            ->text('NAICS Code')

            /*
            |--------------------------------------------------------------------------
            | Ownership Information
            |--------------------------------------------------------------------------
            */

            ->section('Ownership Information')

            ->text('Member / Owner Information', [
                'required' => true,
            ])

            ->number('Percentage Ownership')

            ->number('Number of Members')

            ->text('Authorized Person')

            ->radio(
                'EIN Required',
                [
                    'Yes',
                    'No',
                ]
            )

            ->radio(
                'Operating Agreement Required',
                [
                    'Yes',
                    'No',
                ]
            )

            ->radio(
                'Expedited Filing',
                [
                    'Yes',
                    'No',
                ]
            )

            /*
            |--------------------------------------------------------------------------
            | Uploads
            |--------------------------------------------------------------------------
            */

            ->section('Required Documents')

            ->file('Owner ID', [
                'required' => true,
            ])

            ->file('Passport')

            ->file('Utility Bill')

            ->finish();
    }
}