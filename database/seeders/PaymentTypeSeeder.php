<?php

namespace Database\Seeders;

use App\Models\PaymentType;
use Illuminate\Database\Seeder;

class PaymentTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            ['name' => 'card'],
            ['name' => 'cheque'],
        ];

        foreach ($data as $item) {
            PaymentType::updateOrCreate(
                ['name' => $item['name']], // Lookup
                $item                      // Create/Update values
            );
        }
    }
}
