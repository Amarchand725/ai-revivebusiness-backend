<?php

namespace Database\Seeders;

use App\Models\ServiceCategory;
use App\Models\Status;
use Illuminate\Database\Seeder;

class ServiceCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $statusId = Status::where('model', 'ServiceCategory')
            ->where('name', 'Active')
            ->value('id');

        $serviceCategories = [
            [
                'name' => 'Business Formation & Compliance',
                'description' => 'Business formation, entity registration, reinstatement, annual filings, DBA registration, BOI filing, and other compliance services.',
            ],
            [
                'name' => 'Tax & IRS Services',
                'description' => 'Tax preparation, ITIN applications, payroll tax, sales tax, IRS notices, audits, and other tax compliance services.',
            ],
            [
                'name' => 'Accounting & Financial Services',
                'description' => 'Bookkeeping, business planning, accounting, and financial management services.',
            ],
            [
                'name' => 'Banking & Financial Tools',
                'description' => 'Business banking solutions including virtual bank account opening, virtual cards, and DUNS number registration.',
            ],
            [
                'name' => 'Revive Business Brand',
                'description' => 'Revive Business Brand actually this is our website where from we got orders.',
            ],
        ];

        foreach ($serviceCategories as $serviceCategory) {
            ServiceCategory::updateOrCreate(
                ['name' => $serviceCategory['name']],
                [
                    'status_id' => $statusId,
                    'description' => $serviceCategory['description'],
                ]
            );
        }
    }
}
