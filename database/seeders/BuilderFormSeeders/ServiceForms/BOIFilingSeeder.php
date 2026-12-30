<?php

namespace Database\Seeders\BuilderFormSeeders\ServiceForms;

use App\Builders\ServiceFormBuilder;
use App\Models\Service;
use Illuminate\Database\Seeder;

class BOIFilingSeeder extends Seeder
{
    public function run(): void
    {
        $service = Service::where('name', 'BOI Filing')->firstOrFail();

        ServiceFormBuilder::service($service)

            ->title(
                title: 'BOI Filing',
                description: 'Beneficial Ownership Information filing form for collecting company details, beneficial owners, company applicant information, and required documents.'
            )

            /*
            |--------------------------------------------------------------------------
            | Company Information
            |--------------------------------------------------------------------------
            */

            ->section('Company Information')

                ->text('Legal Name', [
                    'required' => true,
                ])

                ->text('EIN', [
                    'required' => true,
                ])

                ->text('Formation State', [
                    'required' => true,
                ])

            /*
            |--------------------------------------------------------------------------
            | Beneficial Owners
            |--------------------------------------------------------------------------
            */

            ->section('Beneficial Owners')

                ->text('Full Name', [
                    'required' => true,
                ])

                ->date('DOB', [
                    'required' => true,
                ])

                ->textarea('Address', [
                    'required' => true,
                ])

                ->number('Ownership %', [
                    'required' => true,
                ])

                ->file('Government ID', [
                    'required' => true,
                ])

            /*
            |--------------------------------------------------------------------------
            | Company Applicant
            |--------------------------------------------------------------------------
            */

            ->section('Company Applicant')

                ->text('Name', [
                    'required' => true,
                ])

                ->textarea('Address', [
                    'required' => true,
                ])

                ->file('ID', [
                    'required' => true,
                ])

            /*
            |--------------------------------------------------------------------------
            | Uploads
            |--------------------------------------------------------------------------
            */

            ->section('Uploads')

                ->file('IDs', [
                    'required' => true,
                ])

            ->finish();
    }
}