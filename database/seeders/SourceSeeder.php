<?php

namespace Database\Seeders;

use App\Models\Source;
use Illuminate\Database\Seeder;

class SourceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $sources = [    
            ['name' => 'brand website'],
            ['name' => 'cold calling'],
            ['name' => 'social'],
            ['name' => 'unknown'],
            ['name' => 'whatsapp'],
            ['name' => 'GCC'],
            ['name' => 'Referral'],
            ['name' => 'Europe'],
            ['name' => 'Lead Form'],
            ['name' => 'U.S - Company Formation'],
            ['name' => 'U.S - Tax Return'],
            ['name' => 'Brand Website'],
        ];

        // Insert the sources into the database
        foreach ($sources as $source) {
            $model = Source::firstOrNew($source);
            $model->toFill($source);
            $model->save();
        }
    }
}