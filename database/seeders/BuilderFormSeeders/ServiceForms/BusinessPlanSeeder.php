<?php

namespace Database\Seeders\BuilderFormSeeders\ServiceForms;

use App\Builders\ServiceFormBuilder;
use App\Models\Service;
use Illuminate\Database\Seeder;

class BusinessPlanSeeder extends Seeder
{
    public function run(): void
    {
        $service = Service::where('name', 'Business Plan')->firstOrFail();

        ServiceFormBuilder::service($service)

            ->title(
                title: 'Business Plan',
                description: 'Business plan form for collecting business information, market details, growth strategy, and financial planning requirements.'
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

                ->text('Industry', [
                    'required' => true,
                ])

                ->select('Business Stage', [
                    'Idea Stage',
                    'Startup',
                    'Early Growth',
                    'Established Business',
                ], [
                    'required' => true,
                ])

                ->select('Startup/Existing', [
                    'Startup',
                    'Existing Business',
                ], [
                    'required' => true,
                ])

                ->textarea('Products', [
                    'required' => true,
                ])

                ->textarea('Services', [
                    'required' => true,
                ])

                ->textarea('Target Market', [
                    'required' => true,
                ])

                ->textarea('Competitors')

                ->number('Funding Needed')

                ->number('Financial Projection Years', [
                    'required' => true,
                ])

            ->finish();
    }
}