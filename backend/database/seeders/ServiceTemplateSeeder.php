<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class ServiceTemplateSeeder extends Seeder
{
    /**
     * Add missing service templates and their fields, without touching existing rows.
     */
    public function run(): void
    {
        $categories = require database_path('seeders/data/categories.php');

        foreach (require database_path('seeders/data/service_templates.php') as $templateData) {
            $categoryData = $categories[$templateData['category']];
            $category = Category::where('name', $categoryData['name'])->firstOrFail();

            $subCategoryId = $templateData['sub_category'] === null
                ? null
                : $category->subCategories()
                    ->where('name', $categoryData['sub_categories'][$templateData['sub_category']])
                    ->firstOrFail()
                    ->id;

            $template = $category->serviceTemplates()->firstOrCreate(
                ['name' => $templateData['name'], 'sub_category_id' => $subCategoryId],
                [
                    'description' => $templateData['description'],
                    'requires_location' => $templateData['requires_location'],
                ],
            );

            $sortOrder = 0;

            foreach ($templateData['fields'] as $fieldKey => $field) {
                $template->fields()->firstOrCreate(
                    ['field_key' => $fieldKey],
                    [
                        'label' => $field['label'],
                        'description' => $field['description'] ?? null,
                        'data_type' => $field['type'],
                        'is_required' => $field['required'],
                        'options' => $field['options'] ?? null,
                        'sort_order' => $sortOrder++,
                    ],
                );
            }
        }
    }
}
