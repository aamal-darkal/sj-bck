<?php

namespace Database\Factories;

use App\Models\ServiceTemplate;
use App\Models\TemplateField;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TemplateField>
 */
class TemplateFieldFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'template_id' => ServiceTemplate::factory(),
            'field_key' => 'field_'.fake()->unique()->numberBetween(1, 99999),
            'label' => 'حقل تجريبي',
            'description' => null,
            'data_type' => 'text',
            'is_required' => false,
            'options' => null,
            'sort_order' => 0,
        ];
    }

    /**
     * @param  array<int, string>  $options
     */
    public function select(array $options = ['مفردة', 'مزدوجة']): static
    {
        return $this->state(['data_type' => 'select', 'options' => $options]);
    }
}
