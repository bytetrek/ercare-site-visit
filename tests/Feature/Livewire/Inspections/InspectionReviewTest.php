<?php

use App\Livewire\Inspections\InspectionReview;
use App\Models\Inspection;
use App\Models\InspectionQuestion;
use App\Models\Issue;
use App\Models\Location;
use App\Models\User;
use App\Notifications\IssueStatusChanged;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

test('a user who can view the facility sees the report', function () {
    $manager = User::factory()->create();
    $location = Location::factory()->create(['name' => 'Killeen']);
    $manager->locations()->attach($location, ['can_view' => true, 'can_inspect' => false]);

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

/**
 * Add one open issue to a report.
 */
function addOpenIssue(Inspection $inspection): Issue
{
    $question = InspectionQuestion::factory()->create([
        'inspection_id' => $inspection->id,
        'answer' => 'no',
    ]);

    return Issue::factory()->create([
        'inspection_id' => $inspection->id,
        'inspection_question_id' => $question->id,
        'location_id' => $inspection->location_id,
    ]);
}

test('resolving an issue saves the notes, who resolved it and when', function () {
    $director = User::factory()->regionalDirector()->create();
    $inspection = Inspection::factory()->open()->create();
    $issue = addOpenIssue($inspection);

    Livewire::actingAs($director)
        ->test(InspectionReview::class, ['inspection' => $inspection])
        ->set('issueNotes.'.$issue->id, 'Replaced the bulb')
        ->call('resolveIssue', $issue->id)
        ->assertHasNoErrors()
        ->assertSee('Resolved by '.$director->name);

    $issue->refresh();

    expect($issue->status)->toBe('resolved');
    expect($issue->resolution_notes)->toBe('Replaced the bulb');
    expect($issue->resolved_by)->toBe($director->id);
    expect($issue->resolved_at)->not->toBeNull();
});

test('reopening an issue clears the notes, who resolved it and when', function () {
    $director = User::factory()->regionalDirector()->create();
    $inspection = Inspection::factory()->closed()->create();
    $issue = addOpenIssue($inspection);
    $issue->update([
        'status' => 'resolved',
        'resolution_notes' => 'Replaced the bulb',
        'resolved_by' => $director->id,
        'resolved_at' => now(),
    ]);

    Livewire::actingAs($director)
        ->test(InspectionReview::class, ['inspection' => $inspection])
        ->call('reopenIssue', $issue->id);

    $issue->refresh();

    expect($issue->status)->toBe('open');
    expect($issue->resolution_notes)->toBeNull();
    expect($issue->resolved_by)->toBeNull();
    expect($issue->resolved_at)->toBeNull();
});

test('the last resolved issue closes the report and a reopen opens it again', function () {
    $director = User::factory()->regionalDirector()->create();
    $inspection = Inspection::factory()->open()->create();
    $firstIssue = addOpenIssue($inspection);
    $secondIssue = addOpenIssue($inspection);

    $page = Livewire::actingAs($director)
        ->test(InspectionReview::class, ['inspection' => $inspection]);

    // One of two issues resolved: the report stays open.
    $page->set('issueNotes.'.$firstIssue->id, 'Fixed')
        ->call('resolveIssue', $firstIssue->id);

    $inspection->refresh();

    expect($inspection->status)->toBe('open');
    expect($inspection->closed_at)->toBeNull();

    // The last issue resolved: the report closes.
    $page->set('issueNotes.'.$secondIssue->id, 'Fixed too')
        ->call('resolveIssue', $secondIssue->id);

    $inspection->refresh();

    expect($inspection->status)->toBe('closed');
    expect($inspection->closed_at)->not->toBeNull();

    // One issue reopened: the report opens again.
    $page->call('reopenIssue', $firstIssue->id);

    $inspection->refresh();

    expect($inspection->status)->toBe('open');
    expect($inspection->closed_at)->toBeNull();
});

test('resolution notes are required when resolving an issue', function () {
    $director = User::factory()->regionalDirector()->create();
    $inspection = Inspection::factory()->open()->create();
    $issue = addOpenIssue($inspection);

    Livewire::actingAs($director)
        ->test(InspectionReview::class, ['inspection' => $inspection])
        ->call('resolveIssue', $issue->id)
        ->assertHasErrors('issueNotes.'.$issue->id);

    expect($issue->refresh()->status)->toBe('open');
});

test('a view-only user sees no buttons and cannot resolve or reopen an issue', function () {
    $manager = User::factory()->create();
    $inspection = Inspection::factory()->open()->create();
    $manager->locations()->attach($inspection->location, ['can_view' => true, 'can_inspect' => false]);
    $issue = addOpenIssue($inspection);

    Livewire::actingAs($manager)
        ->test(InspectionReview::class, ['inspection' => $inspection])
        ->assertDontSee('Mark resolved')
        ->set('issueNotes.'.$issue->id, 'Fixed')
        ->call('resolveIssue', $issue->id)
        ->assertForbidden();

    Livewire::actingAs($manager)
        ->test(InspectionReview::class, ['inspection' => $inspection])
        ->call('reopenIssue', $issue->id)
        ->assertForbidden();

    expect($issue->refresh()->status)->toBe('open');
});

test('resolving and reopening an issue notifies the managers and directors, but not the person who did it', function () {
    Notification::fake();

    $inspection = Inspection::factory()->open()->create();
    $issue = addOpenIssue($inspection);

    $resolver = User::factory()->regionalDirector()->create();
    $otherDirector = User::factory()->regionalDirector()->create();
    $manager = User::factory()->create();
    $manager->locations()->attach($inspection->location, ['can_view' => true, 'can_inspect' => true]);
    $viewOnlyManager = User::factory()->create();
    $viewOnlyManager->locations()->attach($inspection->location, ['can_view' => true, 'can_inspect' => false]);

    Livewire::actingAs($resolver)
        ->test(InspectionReview::class, ['inspection' => $inspection])
        ->set('issueNotes.'.$issue->id, 'Fixed')
        ->call('resolveIssue', $issue->id)
        ->call('reopenIssue', $issue->id);

    Notification::assertSentToTimes($otherDirector, IssueStatusChanged::class, 2);
    Notification::assertSentToTimes($manager, IssueStatusChanged::class, 2);
    Notification::assertNotSentTo([$resolver, $viewOnlyManager], IssueStatusChanged::class);
});

test('resolving an issue that someone else already resolved changes nothing', function () {
    Notification::fake();

    $director = User::factory()->regionalDirector()->create();
    $otherDirector = User::factory()->regionalDirector()->create();
    $inspection = Inspection::factory()->open()->create();
    $issue = addOpenIssue($inspection);

    $page = Livewire::actingAs($director)
        ->test(InspectionReview::class, ['inspection' => $inspection])
        ->set('issueNotes.'.$issue->id, 'My notes');

    // Meanwhile someone else resolves the issue.
    $issue->update([
        'status' => 'resolved',
        'resolution_notes' => 'Fixed by the other director',
        'resolved_by' => $otherDirector->id,
        'resolved_at' => now(),
    ]);

    $page->call('resolveIssue', $issue->id);

    $issue->refresh();

    expect($issue->resolution_notes)->toBe('Fixed by the other director');
    expect($issue->resolved_by)->toBe($otherDirector->id);
    Notification::assertNothingSent();
});

test('reopening an issue that someone else already reopened changes nothing', function () {
    Notification::fake();

    $director = User::factory()->regionalDirector()->create();
    $inspection = Inspection::factory()->open()->create();
    $issue = addOpenIssue($inspection);

    Livewire::actingAs($director)
        ->test(InspectionReview::class, ['inspection' => $inspection])
        ->call('reopenIssue', $issue->id);

    expect($issue->refresh()->status)->toBe('open');
    Notification::assertNothingSent();
});
