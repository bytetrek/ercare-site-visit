<?php

use App\Livewire\Issues\IssueTracker;
use App\Models\Issue;
use App\Models\Location;
use App\Models\User;
use Livewire\Livewire;

test('the page opens for a signed-in user', function () {
    Livewire::withoutLazyLoading();

    $director = User::factory()->regionalDirector()->create();
    $issue = Issue::factory()->create();

    $this->actingAs($director)
        ->get(route('issues.index'))
        ->assertOk()
        ->assertSee($issue->description);
});

test("a facility manager does not see another facility's issues", function () {
    $manager = User::factory()->create();
    $ownLocation = Location::factory()->create();
    $manager->locations()->attach($ownLocation, ['can_view' => true, 'can_inspect' => false]);

    $ownIssue = Issue::factory()->create(['location_id' => $ownLocation->id]);
    $otherIssue = Issue::factory()->create();

    Livewire::actingAs($manager)
        ->test(IssueTracker::class)
        ->assertViewHas('issues', function ($issues) use ($ownIssue) {
            return $issues->pluck('id')->all() === [$ownIssue->id];
        })
        // Asking for the other facility in the filter shows nothing.
        ->set('facility', (string) $otherIssue->location_id)
        ->assertViewHas('issues', function ($issues) {
            return $issues->isEmpty();
        });
});

test('the status filter shows open issues first, then resolved or all', function () {
    $director = User::factory()->regionalDirector()->create();

    $openIssue = Issue::factory()->create();
    $resolvedIssue = Issue::factory()->create([
        'status' => 'resolved',
        'resolved_by' => $director->id,
        'resolved_at' => now(),
    ]);

    Livewire::actingAs($director)
        ->test(IssueTracker::class)
        ->assertViewHas('issues', function ($issues) use ($openIssue) {
            return $issues->pluck('id')->all() === [$openIssue->id];
        })
        ->set('status', 'resolved')
        ->assertViewHas('issues', function ($issues) use ($resolvedIssue) {
            return $issues->pluck('id')->all() === [$resolvedIssue->id];
        })
        ->assertSee('Resolved by '.$director->name)
        ->set('status', 'all')
        ->assertViewHas('issues', function ($issues) {
            return $issues->count() === 2;
        });
});

test('the facility filter works', function () {
    $director = User::factory()->regionalDirector()->create();

    $firstIssue = Issue::factory()->create();
    Issue::factory()->create();

    Livewire::actingAs($director)
        ->test(IssueTracker::class)
        ->set('facility', (string) $firstIssue->location_id)
        ->assertViewHas('issues', function ($issues) use ($firstIssue) {
            return $issues->pluck('id')->all() === [$firstIssue->id];
        });
});

test('an issue open for more than 30 days is marked overdue', function () {
    $director = User::factory()->regionalDirector()->create();

    $oldIssue = Issue::factory()->create(['created_at' => now()->subDays(31)]);
    $newIssue = Issue::factory()->create(['created_at' => now()->subDays(12)]);

    Livewire::actingAs($director)
        ->test(IssueTracker::class)
        ->assertViewHas('overdueIds', [$oldIssue->id])
        ->assertViewHas('daysOpen', [$newIssue->id => 12, $oldIssue->id => 31])
        ->assertSee('Overdue')
        ->assertSee('open 12 days');
});
