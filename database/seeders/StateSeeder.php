<?php

namespace Database\Seeders;

use App\Models\State;
use Exception;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StateSeeder extends Seeder
{
    public function run()
    {
        Schema::disableForeignKeyConstraints();
        DB::table('states')->truncate();

        $states = json_decode(file_get_contents(database_path('seederData/states.json')), true);

        foreach ($states as $state) {
            try {
                $model = State::firstOrNew([
                    'country_id' => $state['country_id'],
                    'name'       => $state['name'],
                ]);

                $model->fill($state); // or toFill($state) if it's your custom method
                $model->save();

            } catch (Exception $e) {
                $this->command->error($e->getMessage());
            }
        }

        Schema::enableForeignKeyConstraints();
    }
}
