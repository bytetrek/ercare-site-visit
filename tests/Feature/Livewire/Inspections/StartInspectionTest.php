<?php

use App\Livewire\Inspections\StartInspection;
use App\Models\ChecklistQuestion;
use App\Models\ChecklistSection;
use App\Models\Inspection;
use App\Models\InspectionQuestion;
use App\Models\Location;
use App\Models\User;
use Livewire\Livewire;

test('begin creates a draft with a copy of the active checklist questions', function () {
    $user = User::factory()->regionalDirector()->create();
    $location = Location::factory()->create();
    $section = ChecklistSection::factory()->create();

    ChecklistQuestion::factory()->create(['checklist_section_id' => $section->id, 'text' => 'Doors operational', 'sort_order' => 1]);
    ChecklistQuestion::factory()->create(['checklist_section_id' => $section->id, 'text' => 'Retired question', 'sort_order' => 2, 'is_active' => false]);

    $group = ChecklistQuestion::factory()->create(['checklist_section_id' => $section->id, 'text' => 'Fire Safety', 'sort_order' => 3]);
    ChecklistQuestion::factory()->create(['checklist_section_id' => $section->id, 'parent_id' => $group->id, 'text' => 'Fire walls labeled', 'creates_issue' => false, 'sort_order' => 1]);
    ChecklistQuestion::factory()->create(['checklist_section_id' => $section->id, 'parent_id' => $group->id, 'text' => 'Retired sub-question', 'sort_order' => 2, 'is_active' => false]);

    $component = Livewire::actingAs($user)
        ->test(StartInspection::class)
        ->set('locationId', (string) $location->id)
        ->call('begin');

    $inspection = Inspection::sole();

    $component->assertRedirect(route('inspections.edit', $inspection));

    expect($inspection->user_id)->toBe($user->id);
    expect($inspection->location_id)->toBe($location->id);
    expect($inspection->status)->toBe('draft');
    expect($inspection->inspection_date->isToday())->toBeTrue();

    // The two retired questions are left out.
    expect(InspectionQuestion::pluck('text')->all())->toBe(['Doors operational', 'Fire Safety', 'Fire walls labeled']);

    $copiedGroup = InspectionQuestion::where('text', 'Fire Safety')->sole();

    $this->assertDatabaseHas('inspection_questions', [
        'inspection_id' => $inspection->id,
        'checklist_section_id' => $section->id,
        'parent_id' => $copiedGroup->id,
        'text' => 'Fire walls labeled',
        'creates_issue' => false,
        'answer' => null,
    ]);
});

test('begin opens the existing draft instead of creating a second one', function () {
    $user = User::factory()->regionalDirector()->create();
    $location = Location::factory()->create();
    $draft = Inspection::factory()->create(['user_id' => $user->id, 'location_id' => $location->id]);

    Livewire::actingAs($user)
        ->test(StartInspection::class)
        ->set('locationId', (string) $location->id)
        ->call('begin')
        ->assertRedirect(route('inspections.edit', $draft));

    expect(Inspection::count())->toBe(1);
});

test('a user without inspect access cannot begin an inspection', function () {
    $manager = User::factory()->create();
    $location = Location::factory()->create();

    // View access only is not enough.
    $manager->locations()->attach($location, ['can_view' => true, 'can_inspect' => false]);

    Livewire::actingAs($manager)
        ->test(StartInspection::class)
        ->set('locationId', (string) $location->id)
        ->call('begin')
        ->assertForbidden();

    expect(Inspection::count())->toBe(0);
});

test('an inspection cannot begin at an inactive facility', function () {
    $user = User::factory()->regionalDirector()->create();
    $location = Location::factory()->inactive()->create();

    Livewire::actingAs($user)
        ->test(StartInspection::class)
        ->set('locationId', (string) $location->id)
        ->call('begin')
        ->assertForbidden();

    expect(Inspection::count())->toBe(0);
});

test('the visit date cannot be in the future', function () {
    $user = User::factory()->regionalDirector()->create();
    $location = Location::factory()->create();

    Livewire::actingAs($user)
        ->test(StartInspection::class)
        ->set('locationId', (string) $location->id)
        ->set('inspectionDate', today()->addDay()->toDateString())
        ->call('begin')
        ->assertHasErrors('inspectionDate');

    expect(Inspection::count())->toBe(0);
});

test("starting a draft does not change the facility's version", function () {
    $user = User::factory()->regionalDirector()->create();
    $location = Location::factory()->create();
    $versionBefore = $location->refresh()->updated_at;

    $this->travel(5)->minutes();

    Livewire::actingAs($user)
        ->test(StartInspection::class)
        ->set('locationId', (string) $location->id)
        ->call('begin');

    expect(Inspection::count())->toBe(1);
    expect($location->refresh()->updated_at->equalTo($versionBefore))->toBeTrue();
});

test('admins and regional directors can choose every active facility', function (string $role) {
    $user = User::factory()->{$role}()->create();
    Location::factory()->create(['name' => 'Killeen']);
    Location::factory()->create(['name' => 'Frisco']);
    Location::factory()->inactive()->create(['name' => 'Preston']);

    Livewire::actingAs($user)
        ->test(StartInspection::class)
        ->assertViewHas('facilities', function ($facilities) {
            return $facilities->pluck('name')->all() === ['Frisco', 'Killeen'];
        });
})->with([
    'admin' => 'admin',
    'regional director' => 'regionalDirector',
]);

test('a facility manager can only choose active facilities they can inspect', function () {
    $manager = User::factory()->create();
    $inspectLocation = Location::factory()->create(['name' => 'Killeen']);
    $viewOnlyLocation = Location::factory()->create(['name' => 'Frisco']);
    $inactiveLocation = Location::factory()->inactive()->create(['name' => 'Preston']);
    Location::factory()->create(['name' => 'College Station']);

    $manager->locations()->attach($inspectLocation, ['can_view' => true, 'can_inspect' => true]);
    $manager->locations()->attach($viewOnlyLocation, ['can_view' => true, 'can_inspect' => false]);
    $manager->locations()->attach($inactiveLocation, ['can_view' => true, 'can_inspect' => true]);

    Livewire::actingAs($manager)
        ->test(StartInspection::class)
        ->assertViewHas('facilities', function ($facilities) {
            return $facilities->pluck('name')->all() === ['Killeen'];
        });
});
