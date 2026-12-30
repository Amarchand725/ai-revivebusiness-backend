<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\BrandCategory;
use App\Models\PaymentAccount;
use Illuminate\Database\Seeder;

class BrandSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $brandCategoryId = BrandCategory::where("name", 'writing')->value('id');
        $paymentAccountId = PaymentAccount::where("name", 'Maxis Marketing Solutions Hub')->value('id');

        $model = Brand::updateOrCreate(
            [
                'name' => 'Revive Business Filing',
            ],
            [
                'brand_category_id' => $brandCategoryId ?? null,
                'name'              => 'Revive Business Filing',
                'type'              => 'PPC',
                'logo'              => null,
                'url'               => 'https://revive-business.com/',
                'address'           => '9250 Reseda Blvd, Unit 10052 Northridge, CA 91324 United States',
                'invoice_limit'     => 2501,
                'ip_address'        => request()->ip(),
            ]
        );

        $brandPaymentAccount['payment_account_id'] = $paymentAccountId;
        $brandPaymentAccount['status'] = 1;
        
        $paymentAccounts = $model->paymentAccounts()->firstOrNew();
        $paymentAccounts->toFill($brandPaymentAccount);
        $paymentAccounts->save();
    }
}
