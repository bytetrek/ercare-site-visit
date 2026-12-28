<?php

namespace Database\Factories;

use App\Models\TemplateItem;
use App\Models\TemplateSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TemplateItem>
 */
class TemplateItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'template_section_id' => TemplateSection::factory(),
            'parent_item_id' => null,
            'measure_text' => fake()->sentence(4),
            'creates_issue' => true,
            'is_active' => true,
            'sort_order' => 1,
        ];
    }
}
