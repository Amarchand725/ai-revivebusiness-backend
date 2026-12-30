<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\BrandPaymentAccount;
use App\Models\PaymentAccount;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class BrandPaymentAccountSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (Brand::all() as $brand) {
            for ($i = 0; $i < 5; $i++) {

                BrandPaymentAccount::updateOrCreate(
                    [
                        'brand_id' => $brand->id,
                        'priority' => $i + 1,
                    ],
                    [
                        'author_id' => User::inRandomOrder()->value('id'),
                        'payment_account_id' => PaymentAccount::where('status', 'active')
                            ->inRandomOrder()
                            ->value('id'),
                    ]
                );
            }
        }
    }
}
