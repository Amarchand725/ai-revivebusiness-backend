<?php

namespace Database\Seeders;

use App\Models\EquipmentModel;
use App\Models\EquipmentType;
use App\Models\Manufacturer;
use Illuminate\Database\Seeder;

class EquipmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $equipmentTypes = [
            ['name' => 'Terminal'],
            ['name' => 'Gateway'],
            ['name' => 'Software'],
        ];

        $manufacturers = [
            ['name' => 'Verifone'],
            ['name' => 'Ingenico'],
            ['name' => 'PAX'],
            ['name' => 'Clover'],
            ['name' => 'Square'],
        ];

        $equipmentModels = [
            ['name' => 'VX520'],
            ['name' => 'VX680'],
            ['name' => 'ICT250'],
            ['name' => 'IPP320'],
            ['name' => 'A920'],
        ];

        foreach ($equipmentTypes as $type) {
            EquipmentType::updateOrCreate(
                ['name' => $type['name']],
                $type
            );
        }

        foreach ($manufacturers as $manufacturer) {
            Manufacturer::updateOrCreate(
                ['name' => $manufacturer['name']],
                $manufacturer
            );
        }

        foreach ($equipmentModels as $model) {
            EquipmentModel::updateOrCreate(
                ['name' => $model['name']],
                $model
            );
        }
    }
}