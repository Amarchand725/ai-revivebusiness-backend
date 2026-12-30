<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        Auth::loginUsingId(1);

        $this->call([
            CountrySeeder::class,
            StateSeeder::class,
            CitySeeder::class,
            SourceSeeder::class,
            CurrencySeeder::class,
            RolePermissionSeeder::class,
            StatusSeeder::class,
            ServiceCategorySeeder::class,
            ServiceSeeder::class,
            ServiceRequirementSeeder::class,
            UserSeeder::class,
            AttributeTypeSeeder::class,
            AttributeSeeder::class,
            EquipmentSeeder::class,
            PaymentGatewaySeeder::class,
            PaymentTypeSeeder::class,
            PaymentAccountSeeder::class,
            BrandCategorySeeder::class,
            BrandSeeder::class,
            LeadQuizSeeder::class,
            // LeadSeeder::class,
            // CustomerSeeder::class,
            CompanySeeder::class,
            TaskTypeSeeder::class,
            TaskCategorySeeder::class,
        ]);
    }
}
