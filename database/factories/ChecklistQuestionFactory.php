<?php

namespace Database\Factories;

use App\Models\ChecklistQuestion;
use App\Models\ChecklistSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChecklistQuestion>
 */
class ChecklistQuestionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'checklist_section_id' => ChecklistSection::factory(),
            'parent_id' => null,
            'text' => fake()->sentence(4),
            'creates_issue' => true,
            'is_active' => true,
            'sort_order' => 1,
        ];
    }
}
