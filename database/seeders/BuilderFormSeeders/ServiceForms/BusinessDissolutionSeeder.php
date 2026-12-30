<?php

namespace Database\Seeders\BuilderFormSeeders\ServiceForms;

use App\Builders\ServiceFormBuilder;
use App\Models\Service;
use Illuminate\Database\Seeder;

class BusinessDissolutionSeeder extends Seeder
{
    public function run(): void
    {
        $service = Service::where('name', 'Business Dissolution')->firstOrFail();

        ServiceFormBuilder::service($service)

            ->title(
                title: 'Business Dissolution',
                description: 'Business dissolution application form.'
            )

            /*
            |--------------------------------------------------------------------------
            | Business Information
            |--------------------------------------------------------------------------
            */

            ->section('Business Information')

            ->text('Business Name', [
                'required' => true,
            ])

            ->text('State', [
                'required' => true,
            ])

            ->select(
                'Entity Type',
                [
                    'LLC',
                    'C-Corp',
                    'S-Corp',
                    'Non-Profit',
                    'Partnership',
                    'Sole Proprietorship',
                ],
                [
                    'required' => true,
                ]
            )

            ->text('EIN')

            ->date('Date to Dissolve', [
                'required' => true,
            ])

            ->textarea('Reason')

            ->radio(
                'Outstanding Taxes Cleared?',
                [
                    'Yes',
                    'No',
                ]
            )

            ->radio(
                'Pending Lawsuits?',
                [
                    'Yes',
                    'No',
                ]
            )

            /*
            |--------------------------------------------------------------------------
            | Required Documents
            |--------------------------------------------------------------------------
            */

            ->section('Required Documents')

            ->file('Resolution Document', [
                'required' => true,
            ])

            ->finish();
    }
}