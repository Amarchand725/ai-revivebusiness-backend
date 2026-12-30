<?php

namespace Database\Seeders;

use App\Models\BrandCategory;
use Illuminate\Database\Seeder;

class BrandCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            "writing",
            "design",
            "app",
            "seo",
            "amazon",
            "nft",
            "3d-video",
        ];

        foreach ($categories as $category) {
            BrandCategory::updateOrCreate(
                ['name' => $category], // Lookup
                ['name' => $category]  // Values to create/update
            );
        }
    }
}
