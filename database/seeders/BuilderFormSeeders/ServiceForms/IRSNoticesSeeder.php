<?php

namespace Database\Seeders\BuilderFormSeeders\ServiceForms;

use App\Builders\ServiceFormBuilder;
use App\Models\Service;
use Illuminate\Database\Seeder;

class IRSNoticesSeeder extends Seeder
{
    public function run(): void
    {
        $service = Service::where('name', 'IRS Notices')->firstOrFail();

        ServiceFormBuilder::service($service)

            ->title(
                title: 'IRS Notices',
                description: 'IRS notice response form for collecting notice details, deadlines, descriptions, and supporting documents.'
            )

            /*
            |--------------------------------------------------------------------------
            | Notice Information
            |--------------------------------------------------------------------------
            */

            ->section('Notice Information')

                ->text('Notice Type', [
                    'required' => true,
                ])

                ->text('Notice Number', [
                    'required' => true,
                ])

                ->date('IRS Letter Date', [
                    'required' => true,
                ])

                ->date('Response Deadline')

                ->textarea('Description', [
                    'required' => true,
                ])

            /*
            |--------------------------------------------------------------------------
            | Uploads
            |--------------------------------------------------------------------------
            */

            ->section('Uploads')

                ->file('IRS Notice', [
                    'required' => true,
                ])

                ->file('Supporting Documents')

            ->finish();
    }
}