<?php

namespace Database\Seeders\BuilderFormSeeders\ServiceForms;

use App\Builders\ServiceFormBuilder;
use App\Models\Service;
use Illuminate\Database\Seeder;

class BookkeepingSeeder extends Seeder
{
    public function run(): void
    {
        $service = Service::where('name', 'Bookkeeping')->firstOrFail();

        ServiceFormBuilder::service($service)

            ->title(
                title: 'Bookkeeping',
                description: 'Bookkeeping service form for collecting business details, accounting requirements, and supporting documents.'
            )

            /*
            |--------------------------------------------------------------------------
            | Business Details
            |--------------------------------------------------------------------------
            */

            ->section('Business Details')

                ->text('Business Name', [
                    'required' => true,
                ])

                ->text('Accounting Software', [
                    'required' => true,
                ])

                ->number('Monthly Transactions', [
                    'required' => true,
                ])

                ->number('Number of Accounts', [
                    'required' => true,
                ])

                ->text('Fiscal Year', [
                    'required' => true,
                ])

            /*
            |--------------------------------------------------------------------------
            | Services Required
            |--------------------------------------------------------------------------
            */

            ->section('Services Required')

                ->checkbox('Services Required', [
                    'Monthly Bookkeeping',
                    'Cleanup',
                    'Reconciliation',
                    'Financial Statements',
                ], [
                    'required' => true,
                ])

            /*
            |--------------------------------------------------------------------------
            | Uploads
            |--------------------------------------------------------------------------
            */

            ->section('Uploads')

                ->file('Bank Statements')

                ->file('Credit Card Statements')

                ->file('QuickBooks Backup')

            ->finish();
    }
}