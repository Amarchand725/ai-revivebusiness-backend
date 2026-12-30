<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Currency;
use App\Models\Status;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CompanySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $status_Id = Status::where('model', 'Company')->where('name', 'Active')->value('id');
        $currencyId = Currency::where('name', 'USD')->value('id');
        $companies = [    
            [
                'status_id' => $status_Id,
                'currency_id' => $currencyId,
                'name'=>'Revive Business',
                'phone'=>'3454545',
                'email'=>'revivebusiness@gmail.com',
            ],
            [
                'status_id' => $status_Id,
                'currency_id' => $currencyId,
                'name'=>'APX',
                'phone'=>'2223454545',
                'email'=>'apx@gmail.com',
            ],
            [
                'status_id' => $status_Id,
                'currency_id' => $currencyId,
                'name'=>'ORN',
                'phone'=>'3454444545',
                'email'=>'orn@gmail.com',
            ],
            [
                'status_id' => $status_Id,
                'currency_id' => $currencyId,
                'name'=>'Ino',
                'phone'=>'34545455555',
                'email'=>'ino@gmail.com',
            ],
        ];
        
        // Insert the services into the database
        foreach ($companies as $company) {
            $model = Company::firstOrNew($company);
            $company['slug'] = Str::slug($company['name']);
            $model->toFill($company);
            $model->save();
        }
    }
}
