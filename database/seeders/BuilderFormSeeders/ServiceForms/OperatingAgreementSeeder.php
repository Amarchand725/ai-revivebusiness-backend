<?php

namespace Database\Seeders\BuilderFormSeeders\ServiceForms;

use App\Builders\ServiceFormBuilder;
use App\Models\Service;
use Illuminate\Database\Seeder;

class OperatingAgreementSeeder extends Seeder
{
    public function run(): void
    {
        $service = Service::where('name', 'Operating Agreement')->firstOrFail();

        ServiceFormBuilder::service($service)

            ->title(
                title: 'Operating Agreement',
                description: 'Operating Agreement information form.'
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

                ->radio(
                    'LLC Type',
                    [
                        'Single Member',
                        'Multi Member',
                    ],
                    [
                        'required' => true,
                    ]
                )

                ->number('Number of Members', [
                    'required' => true,
                    'placeholder' => 'Enter total members',
                ])

            /*
            |--------------------------------------------------------------------------
            | Members Information
            |--------------------------------------------------------------------------
            */

            ->section('Members Information')

                ->text('Member Name', [
                    'required' => true,
                ])

                ->number('Ownership Percentage', [
                    'required' => true,
                    'placeholder' => '0 - 100',
                    'help_text' => 'Ownership percentage of the member.',
                ])

            /*
            |--------------------------------------------------------------------------
            | Management Information
            |--------------------------------------------------------------------------
            */

            ->section('Management Information')

                ->radio(
                    'Management Type',
                    [
                        'Manager Managed',
                        'Member Managed',
                    ],
                    [
                        'required' => true,
                    ]
                )

                ->date('Effective Date', [
                    'required' => true,
                ])

            ->finish();
    }
}