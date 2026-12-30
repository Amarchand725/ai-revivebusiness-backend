<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Status;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $statusId = Status::where('model', 'Service')
            ->where('name', 'Active')
            ->value('id');

        // category => [name, internal_charges, external_charges, is_recurring, description]
        $services = [
            'Business Formation & Compliance' => [
                ['Business Formation',            100, 150, true,  1, ''],
                ['Business Dissolution',          100, 150, false, 0, ''],
                ['Reinstatement',                 100, 130, false, 0, ''],
                ['Annual Report Filing',           50, 100, false, 1, ''],
                ['Certificate of Good Standing',   50, 100, false, 0, ''],
                ['Operating Agreement',            50, 100, false, 0, ''],
                ['DBA Formation',                 100, 120, false, 0, ''],
                ['BOI Filing',                    100, 150, false, 1, ''],
            ],

            'Tax & IRS Services' => [
                ['ITIN Application',              150, 180, false, 1, ''],
                ['Personal Tax Return Filing',    150, 180, false, 1, ''],
                ['Business Tax Return Filing',    250, 280, false, 0, ''],
                ['Payroll Tax',                    65,  80, true,  0, 'Depends upon the employees and software but it starts from $65 per month'],
                ['Sales Tax',                      50,  80, true,  0, '$50 per period'],
                ['IRS Notices',                   100, 150, false, 0, 'Cost varies case to case but it starts from $100'],
                ['IRS Audit',                     500, 550, false, 1, 'Cost varies case to case but it starts from $500'],
            ],

            'Accounting & Financial Services' => [
                ['Bookkeeping',                   100, 150, true,  0, 'It starts from $100'],
                ['Business Plan',                 750, 850, false, 0, 'It starts from $750'],
            ],

            'Banking & Financial Tools' => [
                ['Virtual Bank Account Opening',  150, 250, false, 0, '$150 per bank account'],
                ['Virtual Cards Application',     300, 350, false, 0, '$300 per card'],
                ['DUNS Number',                   100, 120, false, 0, ''],
            ],
            'Revive Business Brand' => [
                ['DBA',  150, 250, false, 0, ''],
                ['Nonprofit',     300, 350, false, 0, ''],
                ['LLC',                   100, 120, false, 0, ''],
                ['Corporation',                   100, 120, false, 0, ''],
            ],
        ];

        foreach ($services as $categoryName => $categoryServices) {
            $categoryId = ServiceCategory::where('name', $categoryName)->value('id');

            foreach ($categoryServices as [$name, $internal, $external, $isRecurring, $isPopular, $description]) {
                Service::updateOrCreate(
                    ['name' => $name],
                    [
                        'service_category_id' => $categoryId,
                        'status_id' => $statusId,
                        'is_popular' => $isPopular,
                        'internal_charges' => $internal,
                        'external_charges' => $external,
                        'is_recurring' => $isRecurring,
                        'description' => $description,
                        'is_approved' => 1,
                    ]
                );
            }
        }
    }
}
