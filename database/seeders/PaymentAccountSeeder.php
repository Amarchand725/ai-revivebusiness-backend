<?php

namespace Database\Seeders;

use App\Models\PaymentAccount;
use App\Models\PaymentGateway;
use App\Models\PaymentType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PaymentAccountSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $paymentId = PaymentType::where('name', 'card')->value('id');
        $accountId = PaymentGateway::where('name', 'nmi')->value('id');
        $data = [
            [
                'payment_type_id' => $paymentId,
                'payment_gateway_id' => $accountId,
                'name' => 'Maxis-MARKETING SOLUTIONS HUB',
                'descriptor' => 'Maxis-MARKETING SOLUTIONS HUB',
                'daily_limit' => 5000.00,
                'monthly_limit' => 10000.00,
                'status' => 'active',
                'max_allowed' => 0
            ],

            [
                'payment_type_id' => $paymentId,
                'payment_gateway_id' => $accountId,
                'name' => 'NMI Gateway 1',
                'descriptor' => null,
                'daily_limit' => 12000.00,
                'monthly_limit' => 60000.00,
                'status' => 'active',
                'max_allowed' => 0
            ],

            [
                'payment_type_id' => $paymentId,
                'payment_gateway_id' => $accountId,
                'name' => 'NMI-Dynamo-TheBestBookPublishers-moonlight',
                'descriptor' => 'THE BEST BOOK PUBLISHER CO',
                'daily_limit' => 12000.00,
                'monthly_limit' => 98000.00,
                'status' => 'active',
                'max_allowed' => 0
            ],

            [
                'payment_type_id' => $paymentId,
                'payment_gateway_id' => $accountId,
                'name' => 'NMI-Dynamo-E-StrategicHub-moonlight',
                'descriptor' => 'ESTRATEGIC HUB CO',
                'daily_limit' => 10000.00,
                'monthly_limit' => 98000.00,
                'status' => 'active',
                'max_allowed' => 0
            ],

            [
                'payment_type_id' => $paymentId,
                'payment_gateway_id' => $accountId,
                'name' => 'NMI-Dynamo-E-Strategic Hub-Maverick',
                'descriptor' => 'E-STRATEGIC HUB CO',
                'daily_limit' => 2500.00,
                'monthly_limit' => 20000.00,
                'status' => 'active',
                'max_allowed' => 0
            ],

            [
                'payment_type_id' => $paymentId,
                'payment_gateway_id' => $accountId,
                'name' => 'Dummy NMI',
                'descriptor' => null,
                'daily_limit' => 0.00,
                'monthly_limit' => 0.00,
                'status' => 'active',
                'max_allowed' => 0
            ],

            [
                'payment_type_id' => $paymentId,
                'payment_gateway_id' => $accountId,
                'name' => 'RADNOR INNOVATIONS INC-Wise',
                'descriptor' => null,
                'daily_limit' => 0.00,
                'monthly_limit' => 0.00,
                'status' => 'active',
                'max_allowed' => 0
            ],

            [
                'payment_type_id' => $paymentId,
                'payment_gateway_id' => $accountId,
                'name' => 'Maxis Marketing Solutions Hub',
                'descriptor' => null,
                'daily_limit' => 100000.00,
                'monthly_limit' => 1000000.00,
                'status' => 'active',
                'max_allowed' => 0
            ],
        ];

        $repository = app(\App\Repositories\Contracts\PaymentAccountRepositoryContract::class);

        foreach ($data as $key => $item) {
            $item['data'] = $repository->generateNMIAccountKey($item['name']);
            PaymentAccount::updateOrCreate(
                ['name' => $item['name'] ],
                $item
            );
        }
    }
}
