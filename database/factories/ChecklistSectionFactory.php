<?php

namespace Database\Factories;

use App\Models\ChecklistSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChecklistSection>
 */
class ChecklistSectionFactory extends Factory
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
