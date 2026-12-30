<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Lead;
use App\Models\Source;
use Illuminate\Database\Seeder;

class LeadSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $brand_id = Brand::where('name', 'Revive Business')->value('id');   
        $source_id = Source::where('name', 'social')->value('id');   

        $leads = [
            [
                'name'        => 'Internal Lead',
                'email'       => 'internal.use@mail.com',
                'phone'       => '923000000000',
                'description' => 'Used internal purpose only',
                'source_id'   => $source_id,
                'brand_id'    => $brand_id,
            ],
        ];

        foreach ($leads as $lead) {
            $model = Lead::firstOrNew($lead);
            $model->toFill($lead);
            $model->save();
        }
    }
}
