<?php

namespace Database\Seeders;

use App\Models\PaymentGateway;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PaymentGatewaySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            [
                'name' => 'nmi',
                'meta' => ['secret_api_key', 'public_api_key', 'webhook_secret', 'vault_enabled'],
            ],
            [
                'name' => 'paypal',
                'meta' => ['secret_api_key', 'public_api_key', 'webhook_secret', 'vault_enabled'],
            ],
            [
                'name' => 'stripe',
                'meta' => ['secret_api_key', 'public_api_key', 'webhook_secret', 'vault_enabled'],
            ],
        ];

        foreach ($data as $item) {
            PaymentGateway::updateOrCreate(
                ['name' => $item['name']], // Lookup
                $item                      // Create/Update values
            );
        }
    }
}
