<?php

namespace Database\Factories;

use App\Models\TemplateSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TemplateSection>
 */
class TemplateSectionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->word();

        return [
            'section_key' => $name,
            'section_name' => ucfirst($name),
            'sort_order' => 1,
            'default_answer' => 'yes',
        ];
    }
}
