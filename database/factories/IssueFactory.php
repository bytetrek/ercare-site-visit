<?php

namespace Database\Factories;

use App\Models\Inspection;
use App\Models\InspectionQuestion;
use App\Models\Issue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Issue>
 */
class IssueFactory extends Factory
{
    /**
     * Define the model's default state: an open issue.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $question = InspectionQuestion::factory()->create(['answer' => 'no']);
        $inspection = Inspection::findOrFail($question->inspection_id);

        return [
            'inspection_id' => $question->inspection_id,
            'inspection_question_id' => $question->id,
            'location_id' => $inspection->location_id,
            'description' => $question->text,
            'status' => 'open',
            'resolution_notes' => null,
            'resolved_by' => null,
            'resolved_at' => null,
        ];
    }
}
