<?php

use App\Models\Inspection;
use App\Models\InspectionQuestion;
use App\Models\Issue;
use App\Models\Location;
use App\Models\User;

test('a user who can view the facility sees the report', function () {
    $manager = User::factory()->create();
    $location = Location::factory()->create(['name' => 'Killeen']);
    $manager->setFacilityAccess($location, true, false);

    $inspection = Inspection::factory()->open()->create([
        'location_id' => $location->id,
        'additional_notes' => 'Come back next week',
    ]);
    $question = InspectionQuestion::factory()->create([
        'inspection_id' => $inspection->id,
        'text' => 'Call System Operational',
        'answer' => 'no',
        'explanation' => 'Room 3 does not ring',
    ]);
    Issue::factory()->create([
        'inspection_id' => $inspection->id,
        'inspection_question_id' => $question->id,
        'location_id' => $location->id,
    ]);

    $this->actingAs($manager)
        ->get(route('inspections.show', $inspection))
        ->assertOk()
        ->assertSee('Killeen')
        ->assertSee($inspection->user->name)
        ->assertSee('Call System Operational')
        ->assertSee('Room 3 does not ring')
        ->assertSee('Issue created')
        ->assertSee('Come back next week');
});

test('a user who cannot view the facility cannot see the report', function () {
    $manager = User::factory()->create();
    $inspection = Inspection::factory()->closed()->create();

    $this->actingAs($manager)
        ->get(route('inspections.show', $inspection))
        ->assertForbidden();
});

test('a draft sends its own evaluator to the form', function () {
    $user = User::factory()->regionalDirector()->create();
    $inspection = Inspection::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get(route('inspections.show', $inspection))
        ->assertRedirect(route('inspections.edit', $inspection));
});

test('a draft is hidden from everyone but its evaluator', function () {
    $admin = User::factory()->admin()->create();
    $inspection = Inspection::factory()->create();

    $this->actingAs($admin)
        ->get(route('inspections.show', $inspection))
        ->assertForbidden();
});
