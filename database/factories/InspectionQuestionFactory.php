<?php

namespace Database\Factories;

use App\Models\ChecklistQuestion;
use App\Models\Inspection;
use App\Models\InspectionQuestion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InspectionQuestion>
 */
class InspectionQuestionFactory extends Factory
{
    /**
     * Define the model's default state: an unanswered top-level question.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $checklistQuestion = ChecklistQuestion::factory()->create();

        return [
            'inspection_id' => Inspection::factory(),
            'checklist_section_id' => $checklistQuestion->checklist_section_id,
            'checklist_question_id' => $checklistQuestion->id,
            'parent_id' => null,
            'text' => $checklistQuestion->text,
            'creates_issue' => true,
            'answer' => null,
            'explanation' => null,
            'sort_order' => 1,
        ];
    }
}
