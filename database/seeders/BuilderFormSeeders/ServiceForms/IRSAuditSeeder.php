<?php

namespace Database\Seeders\BuilderFormSeeders\ServiceForms;

use App\Builders\ServiceFormBuilder;
use App\Models\Service;
use Illuminate\Database\Seeder;

class IRSAuditSeeder extends Seeder
{
    public function run(): void
    {
        $service = Service::where('name', 'IRS Audit')->firstOrFail();

        ServiceFormBuilder::service($service)

            ->title(
                title: 'IRS Audit',
                description: 'IRS audit assistance form for collecting audit details, taxpayer information, deadlines, and required documents.'
            )

            /*
            |--------------------------------------------------------------------------
            | Audit Information
            |--------------------------------------------------------------------------
            */

            ->section('Audit Information')

                ->select('Audit Type', [
                    'Personal',
                    'Business',
                    'Payroll',
                    'Sales Tax',
                    'Other',
                ], [
                    'required' => true,
                ])

                ->number('Tax Year', [
                    'required' => true,
                ])

                ->text('Notice Number', [
                    'required' => true,
                ])

                ->select('Business or Personal', [
                    'Business',
                    'Personal',
                ], [
                    'required' => true,
                ])

                ->text('IRS Agent Name')

                ->date('Deadline', [
                    'required' => true,
                ])

            /*
            |--------------------------------------------------------------------------
            | Uploads
            |--------------------------------------------------------------------------
            */

            ->section('Uploads')

                ->file('IRS Letter', [
                    'required' => true,
                ])

                ->file('Previous Returns')

                ->file('Financial Documents')

            ->finish();
    }
}