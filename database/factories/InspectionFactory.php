<?php

namespace Database\Factories;

use App\Models\Inspection;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inspection>
 */
class InspectionFactory extends Factory
{
    /**
     * Define the model's default state: a draft.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'location_id' => Location::factory(),
            'user_id' => User::factory(),
            'inspection_date' => today(),
            'status' => 'draft',
            'additional_notes' => null,
            'submitted_at' => null,
            'closed_at' => null,
        ];
    }

    /**
     * Indicate that the inspection was submitted and still has open issues.
     */
    public function open(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'open',
            'submitted_at' => now(),
        ]);
    }

    /**
     * Indicate that the inspection was submitted and has no open issues left.
     */
    public function closed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'closed',
            'submitted_at' => now(),
            'closed_at' => now(),
        ]);
    }
}
