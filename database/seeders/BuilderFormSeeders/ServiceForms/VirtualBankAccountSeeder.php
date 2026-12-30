<?php

namespace Database\Seeders\BuilderFormSeeders\ServiceForms;

use App\Builders\ServiceFormBuilder;
use App\Models\Service;
use Illuminate\Database\Seeder;

class VirtualBankAccountSeeder extends Seeder
{
    public function run(): void
    {
        $service = Service::where('name', 'Virtual Bank Account Opening')->firstOrFail();

        ServiceFormBuilder::service($service)

            ->title(
                title: 'Virtual Bank Account Opening',
                description: 'Virtual bank account opening form for collecting business information, owner details, and required documents.'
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

                ->text('Country', [
                    'required' => true,
                ])

                ->select('Business Type', [
                    'LLC',
                    'Corporation',
                    'Partnership',
                    'Sole Proprietorship',
                    'Other',
                ], [
                    'required' => true,
                ])

                ->text('EIN', [
                    'required' => true,
                ])

                ->file('Formation Documents', [
                    'required' => true,
                ])

                ->textarea('Owner Information', [
                    'required' => true,
                ])

                ->number('Expected Monthly Volume', [
                    'required' => true,
                ])

                ->checkbox('Currencies Needed', [
                    'USD',
                    'EUR',
                    'GBP',
                    'Other',
                ], [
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

                ->file('Certificate')

                ->file('EIN Letter')

            ->finish();
    }
}