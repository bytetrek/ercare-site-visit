<?php

use App\Livewire\Inspections\InspectionList;
use App\Models\Inspection;
use App\Models\Location;
use App\Models\User;
use Livewire\Livewire;

test('the page opens for a signed-in user', function () {
    Livewire::withoutLazyLoading();

    $director = User::factory()->regionalDirector()->create();
    $inspection = Inspection::factory()->open()->create();

    $this->actingAs($director)
        ->get(route('inspections.index'))
        ->assertOk()
        ->assertSee($inspection->location->name);
});

test('the list shows submitted reports only, not drafts', function () {
    $director = User::factory()->regionalDirector()->create();

    $open = Inspection::factory()->open()->create();
    $closed = Inspection::factory()->closed()->create();
    Inspection::factory()->create();

    Livewire::actingAs($director)
        ->test(InspectionList::class)
        ->assertViewHas('inspections', function ($inspections) use ($open, $closed) {
            return $inspections->pluck('id')->sort()->values()->all() === [$open->id, $closed->id];
        });
});

test("a facility manager does not see another facility's reports", function () {
    $manager = User::factory()->create();
    $ownLocation = Location::factory()->create();
    $manager->locations()->attach($ownLocation, ['can_view' => true, 'can_inspect' => false]);

    $ownReport = Inspection::factory()->open()->create(['location_id' => $ownLocation->id]);
    $otherReport = Inspection::factory()->open()->create();

    Livewire::actingAs($manager)
        ->test(InspectionList::class)
        ->assertViewHas('inspections', function ($inspections) use ($ownReport) {
            return $inspections->pluck('id')->all() === [$ownReport->id];
        })
        // Asking for the other facility in the filter shows nothing.
        ->set('facility', (string) $otherReport->location_id)
        ->assertViewHas('inspections', function ($inspections) {
            return $inspections->isEmpty();
        });
});

test('the facility, status and evaluator filters work', function () {
    $director = User::factory()->regionalDirector()->create();

    $open = Inspection::factory()->open()->create();
    $closed = Inspection::factory()->closed()->create();

    Livewire::actingAs($director)
        ->test(InspectionList::class)
        ->set('facility', (string) $open->location_id)
        ->assertViewHas('inspections', function ($inspections) use ($open) {
            return $inspections->pluck('id')->all() === [$open->id];
        })
        ->set('facility', '')
        ->set('status', 'closed')
        ->assertViewHas('inspections', function ($inspections) use ($closed) {
            return $inspections->pluck('id')->all() === [$closed->id];
        })
        ->set('status', '')
        ->set('evaluator', (string) $open->user_id)
        ->assertViewHas('inspections', function ($inspections) use ($open) {
            return $inspections->pluck('id')->all() === [$open->id];
        });
});

test('the date filters work', function () {
    $director = User::factory()->regionalDirector()->create();

    $december = Inspection::factory()->open()->create(['inspection_date' => '2026-12-10']);
    $november = Inspection::factory()->open()->create(['inspection_date' => '2026-11-10']);

    Livewire::actingAs($director)
        ->test(InspectionList::class)
        ->set('from', '2026-12-01')
        ->assertViewHas('inspections', function ($inspections) use ($december) {
            return $inspections->pluck('id')->all() === [$december->id];
        })
        ->set('from', '')
        ->set('to', '2026-11-30')
        ->assertViewHas('inspections', function ($inspections) use ($november) {
            return $inspections->pluck('id')->all() === [$november->id];
        });
});

test('a report that changed since the last render is highlighted', function () {
    $director = User::factory()->regionalDirector()->create();
    $inspection = Inspection::factory()->open()->create();

    $component = Livewire::actingAs($director)->test(InspectionList::class);

    // Later, someone else changes the report.
    $this->travel(1)->minutes();
    $inspection->touch();

    $component
        ->dispatch('pulse-changed')
        ->assertDispatched('reports-changed', ids: [$inspection->id]);
});

test('admins and regional directors also see the reports of an inactive facility', function (string $role) {
    $user = User::factory()->{$role}()->create();
    $location = Location::factory()->inactive()->create();
    $report = Inspection::factory()->open()->create(['location_id' => $location->id]);

    Livewire::actingAs($user)
        ->test(InspectionList::class)
        ->assertViewHas('inspections', function ($inspections) use ($report) {
            return $inspections->pluck('id')->all() === [$report->id];
        });
})->with([
    'admin' => 'admin',
    'regional director' => 'regionalDirector',
]);
