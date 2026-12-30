<?php

namespace Database\Seeders;

use App\Models\Country;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CountrySeeder extends Seeder
{
    public function run()
    {
        Schema::disableForeignKeyConstraints();
        DB::table('countries')->truncate();
        Schema::enableForeignKeyConstraints();

        $countries = json_decode(file_get_contents(database_path('seederData/countries.json')), true);

        foreach ($countries as $country) {
            $model = Country::firstOrNew($country);
            $model->toFill($country);
            $model->save();
        }
    }
}