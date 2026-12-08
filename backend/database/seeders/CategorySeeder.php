<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Add missing categories with their trip types and sub categories; existing rows are kept, except that a category meant to publish group trips gets that flag.
     */
    public function run(): void
    {
        foreach (require database_path('seeders/data/categories.php') as $categoryData) {
            $category = Category::firstOrCreate(['name' => $categoryData['name']]);

            if ($categoryData['offers_group_trips'] ?? false) {
                $category->update(['offers_group_trips' => true]);
            }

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
