<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Add missing categories with their trip types and sub categories, without touching existing rows.
     */
    public function run(): void
    {
        foreach (require database_path('seeders/data/categories.php') as $categoryData) {
            $category = Category::firstOrCreate(['name' => $categoryData['name']]);

            foreach ($categoryData['trip_types'] as $tripType => $isAnchor) {
                $category->tripTypes()->firstOrCreate(
                    ['trip_type' => $tripType],
                    ['is_anchor' => $isAnchor],
                );
            }

            foreach ($categoryData['sub_categories'] as $subCategoryName) {
                $category->subCategories()->firstOrCreate(['name' => $subCategoryName]);
            }
        }
    }
}
