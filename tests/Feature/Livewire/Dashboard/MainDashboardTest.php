<?php

use App\Livewire\Dashboard\MainDashboard;
use App\Models\Inspection;
use App\Models\Issue;
use App\Models\Location;
use App\Models\User;
use Livewire\Livewire;

test('the page opens for a signed-in user', function () {
    Livewire::withoutLazyLoading();

    $director = User::factory()->regionalDirector()->create();

    $this->actingAs($director)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Due for inspection');
});

test('the dashboard numbers are right', function () {
    $this->travelTo('2026-12-15 10:00:00');

    $director = User::factory()->regionalDirector()->create();
    $location = Location::factory()->create();

    // Two submitted reports this month (one open, one closed), one last month and a draft.
    $openReport = Inspection::factory()->open()->create(['location_id' => $location->id]);
    Inspection::factory()->closed()->create(['location_id' => $location->id]);
    Inspection::factory()->open()->create(['location_id' => $location->id, 'inspection_date' => '2026-11-15']);
    Inspection::factory()->create(['location_id' => $location->id]);

    // Two open issues and a resolved one.
    Issue::factory()->count(2)->create(['inspection_id' => $openReport->id, 'location_id' => $location->id]);
    Issue::factory()->create(['inspection_id' => $openReport->id, 'location_id' => $location->id, 'status' => 'resolved']);

    Livewire::actingAs($director)
        ->test(MainDashboard::class)
        ->assertViewHas('inspectionsThisMonth', 2)
        ->assertViewHas('openReportCount', 2)
        ->assertViewHas('openIssueCount', 2)
        ->assertViewHas('overdueIssueCount', 0)
        ->assertViewHas('issueBars', function ($issueBars) use ($location) {
            return $issueBars === [
                ['id' => $location->id, 'name' => $location->name, 'count' => 2, 'width' => 100],
            ];
        });
});

test('a facility manager only counts their own facilities', function () {
    $manager = User::factory()->create();
    $ownLocation = Location::factory()->create();
    $otherLocation = Location::factory()->create();
    $manager->locations()->attach($ownLocation, ['can_view' => true, 'can_inspect' => false]);

    $ownReport = Inspection::factory()->open()->create(['location_id' => $ownLocation->id]);
    $otherReport = Inspection::factory()->open()->create(['location_id' => $otherLocation->id]);

    Issue::factory()->create(['inspection_id' => $ownReport->id, 'location_id' => $ownLocation->id]);
    Issue::factory()->create(['inspection_id' => $otherReport->id, 'location_id' => $otherLocation->id]);

    Livewire::actingAs($manager)
        ->test(MainDashboard::class)
        ->assertViewHas('inspectionsThisMonth', 1)
        ->assertViewHas('openReportCount', 1)
        ->assertViewHas('openIssueCount', 1)
        ->assertViewHas('canStartInspection', false)
        ->assertDontSee($otherLocation->name);
});

test('"Due for inspection" lists the facilities with no recent visit', function () {
    $this->travelTo('2026-12-15 10:00:00');

    $director = User::factory()->regionalDirector()->create();

    $neverInspected = Location::factory()->create();
    $visitedLongAgo = Location::factory()->create();
    $visitedThisMonth = Location::factory()->create();
    $inactive = Location::factory()->inactive()->create();
    $onlyADraft = Location::factory()->create();

    Inspection::factory()->closed()->create(['location_id' => $visitedLongAgo->id, 'inspection_date' => '2026-10-31']);
    Inspection::factory()->closed()->create(['location_id' => $visitedThisMonth->id, 'inspection_date' => '2026-12-01']);
    Inspection::factory()->create(['location_id' => $onlyADraft->id]);

    Livewire::actingAs($director)
        ->test(MainDashboard::class)
        ->assertViewHas('dueFacilities', function ($dueFacilities) use ($neverInspected, $visitedLongAgo, $visitedThisMonth, $inactive, $onlyADraft) {
            $lastVisitTexts = [];

            foreach ($dueFacilities as $dueFacility) {
                $lastVisitTexts[$dueFacility['id']] = $dueFacility['lastVisitText'];
            }

            return $lastVisitTexts[$neverInspected->id] === 'Never inspected'
                && $lastVisitTexts[$visitedLongAgo->id] === 'Last visit 45 days ago'
                && $lastVisitTexts[$onlyADraft->id] === 'Never inspected'
                && ! isset($lastVisitTexts[$visitedThisMonth->id])
                && ! isset($lastVisitTexts[$inactive->id]);
        });
});

test('an issue open for more than 30 days counts as overdue', function () {
    $director = User::factory()->regionalDirector()->create();

    Issue::factory()->create(['created_at' => now()->subDays(31)]);
    Issue::factory()->create(['created_at' => now()->subDays(29)]);

    // A resolved issue is never overdue, however old it is.
    Issue::factory()->create(['created_at' => now()->subDays(60), 'status' => 'resolved']);

    Livewire::actingAs($director)
        ->test(MainDashboard::class)
        ->assertViewHas('openIssueCount', 2)
        ->assertViewHas('overdueIssueCount', 1);
});
