<?php

namespace Database\Seeders\BuilderFormSeeders\ServiceForms;

use App\Builders\ServiceFormBuilder;
use App\Models\Service;
use Illuminate\Database\Seeder;

class VirtualCardsSeeder extends Seeder
{
    public function run(): void
    {
        $service = Service::where('name', 'Virtual Cards Application')->firstOrFail();

        ServiceFormBuilder::service($service)

            ->title(
                title: 'Virtual Cards Application',
                description: 'Virtual cards application form for collecting business card requirements, spending limits, and employee details.'
            )

            /*
            |--------------------------------------------------------------------------
            | Card Information
            |--------------------------------------------------------------------------
            */

            ->section('Card Information')

                ->text('Business Name', [
                    'required' => true,
                ])

                ->text('Bank Account', [
                    'required' => true,
                ])

                ->number('Number of Cards', [
                    'required' => true,
                ])

                ->number('Spending Limits', [
                    'required' => true,
                ])

                ->textarea('Employee Names', [
                    'required' => true,
                ])

                ->select('Currency', [
                    'USD',
                    'EUR',
                    'GBP',
                    'Other',
                ], [
                    'required' => true,
                ])

                ->textarea('Card Purpose', [
                    'required' => true,
                ])

            ->finish();
    }
}