<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Lead;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CustomerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Lead::whereNotNull('email')
            ->get()
            ->each(function (Lead $lead) {

                Customer::updateOrCreate(
                    [
                        'lead_id' => $lead->id,
                    ],
                    [
                        'name' => $lead->name,
                        'username' => $lead->email,
                        'email' => $lead->email,
                        'phone' => $lead->phone,
                        'status_id' => $lead->status_id,
                        'gender' => $lead->gender,
                        'dob' => $lead->dob,
                        'password' => Hash::make('password'),
                        'unsubscribe_token' => Str::random(64),
                        'email_verified_at' => now(),
                    ]
                );
            });

        $this->command->info('Customers seeded successfully.');
    }
}