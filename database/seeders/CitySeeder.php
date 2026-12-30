<?php

namespace Database\Seeders;

use App\Models\City;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CitySeeder extends Seeder
{
    public function run()
    {
        Schema::disableForeignKeyConstraints();
        DB::table('cities')->truncate();

        $cityFiles = glob(database_path('seederData/splits/cities_*.json'));

        foreach ($cityFiles as $filePath) {
            echo "Seeding: $filePath\n";

            $cities = json_decode(file_get_contents($filePath), true);

            foreach (array_chunk($cities, 1000) as $chunk) {
                foreach ($chunk as $city) {
                    $model = City::firstOrNew([
                        'state_id' => $city['state_id'],
                        'name'     => $city['name'],
                    ]);

                    $model->fill($city);
                    $model->save();
                }
            }
        }

        Schema::enableForeignKeyConstraints();
    }
}