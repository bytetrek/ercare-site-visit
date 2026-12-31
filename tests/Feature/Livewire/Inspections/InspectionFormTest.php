<?php

use App\Livewire\Admin\ChecklistManagement;
use App\Livewire\Inspections\InspectionForm;
use App\Models\ChecklistQuestion;
use App\Models\Inspection;
use App\Models\InspectionQuestion;
use App\Models\Issue;
use App\Models\Location;
use App\Models\User;
use App\Notifications\ReportSubmitted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

test('the evaluator can open their draft', function () {
    $user = User::factory()->regionalDirector()->create();
    $inspection = Inspection::factory()->create(['user_id' => $user->id]);
    InspectionQuestion::factory()->create(['inspection_id' => $inspection->id, 'text' => 'Doors operational']);

    $this->actingAs($user)
        ->get(route('inspections.edit', $inspection))
        ->assertOk()
        ->assertSee($inspection->location->name)
        ->assertSee('Doors operational');
});

test('a user who lost inspect access cannot open or save their draft', function () {
    $manager = User::factory()->create();
    $location = Location::factory()->create();
    $manager->locations()->attach($location, ['can_view' => true, 'can_inspect' => true]);

    $inspection = Inspection::factory()->create(['user_id' => $manager->id, 'location_id' => $location->id]);
    $question = InspectionQuestion::factory()->create(['inspection_id' => $inspection->id]);

    $component = Livewire::actingAs($manager)->test(InspectionForm::class, ['inspection' => $inspection]);

    // The admin takes the inspect access away.
    $manager->locations()->updateExistingPivot($location->id, ['can_inspect' => false]);

    $component
        ->set("answers.{$question->id}.answer", 'yes')
        ->call('saveDraft')
        ->assertForbidden();

    expect($question->refresh()->answer)->toBeNull();

    $this->actingAs($manager)
        ->get(route('inspections.edit', $inspection))
        ->assertForbidden();
});

test("another user cannot open someone else's draft", function () {
    $inspection = Inspection::factory()->create();
    $otherUser = User::factory()->admin()->create();

    $this->actingAs($otherUser)
        ->get(route('inspections.edit', $inspection))
        ->assertForbidden();
});

test('a submitted inspection opens its report instead of the form', function () {
    $user = User::factory()->regionalDirector()->create();
    $inspection = Inspection::factory()->closed()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get(route('inspections.edit', $inspection))
        ->assertRedirect(route('inspections.show', $inspection));
});

test('saveDraft stores the answers, the explanations and the notes', function () {
    $user = User::factory()->regionalDirector()->create();
    $inspection = Inspection::factory()->create(['user_id' => $user->id]);
    $answered = InspectionQuestion::factory()->create(['inspection_id' => $inspection->id]);
    $unanswered = InspectionQuestion::factory()->create(['inspection_id' => $inspection->id]);

    Livewire::actingAs($user)
        ->test(InspectionForm::class, ['inspection' => $inspection])
        ->set("answers.{$answered->id}.answer", 'no')
        ->set("answers.{$answered->id}.explanation", '  Bulb is out  ')
        ->set('additionalNotes', 'Come back next week')
        ->call('saveDraft');

    expect($answered->refresh()->answer)->toBe('no');
    expect($answered->explanation)->toBe('Bulb is out');
    expect($unanswered->refresh()->answer)->toBeNull();

    // Still a draft: nothing is submitted and no issue is created.
    expect($inspection->refresh()->status)->toBe('draft');
    expect($inspection->additional_notes)->toBe('Come back next week');
    expect(Issue::count())->toBe(0);
});

test('saveDraft and markUnanswered tell the page when the answers are saved', function () {
    $user = User::factory()->regionalDirector()->create();
    $inspection = Inspection::factory()->create(['user_id' => $user->id]);
    $question = InspectionQuestion::factory()->create(['inspection_id' => $inspection->id]);

    Livewire::actingAs($user)
        ->test(InspectionForm::class, ['inspection' => $inspection])
        ->call('saveDraft')
        ->assertDispatched('draft-saved');

    Livewire::actingAs($user)
        ->test(InspectionForm::class, ['inspection' => $inspection])
        ->call('markUnanswered', $question->checklist_section_id)
        ->assertDispatched('draft-saved');
});

test('markUnanswered fills in the unanswered questions of one section only', function () {
    $user = User::factory()->regionalDirector()->create();
    $inspection = Inspection::factory()->create(['user_id' => $user->id]);
    $answered = InspectionQuestion::factory()->create(['inspection_id' => $inspection->id, 'answer' => 'no']);
    $unanswered = InspectionQuestion::factory()->create([
        'inspection_id' => $inspection->id,
        'checklist_section_id' => $answered->checklist_section_id,
    ]);
    $otherSection = InspectionQuestion::factory()->create(['inspection_id' => $inspection->id]);

    Livewire::actingAs($user)
        ->test(InspectionForm::class, ['inspection' => $inspection])
        ->call('markUnanswered', $answered->checklist_section_id);

    expect($answered->refresh()->answer)->toBe('no');
    expect($unanswered->refresh()->answer)->toBe('yes');
    expect($otherSection->refresh()->answer)->toBeNull();
});

test('submit refuses while a question is unanswered', function () {
    $user = User::factory()->regionalDirector()->create();
    $inspection = Inspection::factory()->create(['user_id' => $user->id]);
    $answered = InspectionQuestion::factory()->create(['inspection_id' => $inspection->id]);
    InspectionQuestion::factory()->create(['inspection_id' => $inspection->id]);

    Livewire::actingAs($user)
        ->test(InspectionForm::class, ['inspection' => $inspection])
        ->set("answers.{$answered->id}.answer", 'no')
        ->call('submit')
        ->assertNoRedirect();

    expect($inspection->refresh()->status)->toBe('draft');
    expect($inspection->submitted_at)->toBeNull();
    expect(Issue::count())->toBe(0);
});

test('submit creates an issue for each "no" on a question that creates issues, and opens the report', function () {
    $user = User::factory()->regionalDirector()->create();
    $inspection = Inspection::factory()->create(['user_id' => $user->id]);

    $yes = InspectionQuestion::factory()->create(['inspection_id' => $inspection->id, 'text' => 'Doors operational']);
    $no = InspectionQuestion::factory()->create(['inspection_id' => $inspection->id, 'text' => 'Call System Operational']);
    $infoOnly = InspectionQuestion::factory()->create(['inspection_id' => $inspection->id, 'creates_issue' => false]);

    // A group is not answered itself: its sub-question is.
    $group = InspectionQuestion::factory()->create(['inspection_id' => $inspection->id, 'text' => 'Fire Safety']);
    $subQuestion = InspectionQuestion::factory()->create([
        'inspection_id' => $inspection->id,
        'checklist_section_id' => $group->checklist_section_id,
        'parent_id' => $group->id,
        'text' => 'Fire walls sealed',
    ]);

    Livewire::actingAs($user)
        ->test(InspectionForm::class, ['inspection' => $inspection])
        ->set("answers.{$yes->id}.answer", 'yes')
        ->set("answers.{$no->id}.answer", 'no')
        ->set("answers.{$infoOnly->id}.answer", 'no')
        ->set("answers.{$subQuestion->id}.answer", 'no')
        ->call('submit')
        ->assertRedirect(route('inspections.show', $inspection));

    expect($inspection->refresh()->status)->toBe('open');
    expect($inspection->submitted_at)->not->toBeNull();
    expect($inspection->closed_at)->toBeNull();

    expect(Issue::count())->toBe(2);

    $this->assertDatabaseHas('issues', [
        'inspection_id' => $inspection->id,
        'inspection_question_id' => $no->id,
        'location_id' => $inspection->location_id,
        'description' => 'Call System Operational',
        'status' => 'open',
    ]);
    $this->assertDatabaseHas('issues', [
        'inspection_question_id' => $subQuestion->id,
        'description' => 'Fire Safety: Fire walls sealed',
    ]);
});

test('submit closes the report at once when nothing creates an issue', function () {
    $user = User::factory()->regionalDirector()->create();
    $inspection = Inspection::factory()->create(['user_id' => $user->id]);
    $yes = InspectionQuestion::factory()->create(['inspection_id' => $inspection->id]);
    $notApplicable = InspectionQuestion::factory()->create(['inspection_id' => $inspection->id]);

    Livewire::actingAs($user)
        ->test(InspectionForm::class, ['inspection' => $inspection])
        ->set("answers.{$yes->id}.answer", 'yes')
        ->set("answers.{$notApplicable->id}.answer", 'na')
        ->call('submit')
        ->assertRedirect(route('inspections.show', $inspection));

    expect($inspection->refresh()->status)->toBe('closed');
    expect($inspection->submitted_at)->not->toBeNull();
    expect($inspection->closed_at)->not->toBeNull();
    expect(Issue::count())->toBe(0);
});

test('rewording a checklist question does not change an inspection that already started', function () {
    $admin = User::factory()->admin()->create();
    $checklistQuestion = ChecklistQuestion::factory()->create(['text' => 'Doors operational']);
    $question = InspectionQuestion::factory()->create([
        'checklist_section_id' => $checklistQuestion->checklist_section_id,
        'checklist_question_id' => $checklistQuestion->id,
        'text' => 'Doors operational',
    ]);

    Livewire::actingAs($admin)
        ->test(ChecklistManagement::class)
        ->call('rewordQuestion', $checklistQuestion->id, 'All doors work');

    expect($checklistQuestion->refresh()->text)->toBe('All doors work');
    expect($question->refresh()->text)->toBe('Doors operational');
});

test('submit tells the facility managers and the regional directors, but not the submitter', function () {
    Notification::fake();

    $location = Location::factory()->create();

    $submitter = User::factory()->regionalDirector()->create();
    $director = User::factory()->regionalDirector()->create();
    $inactiveDirector = User::factory()->regionalDirector()->inactive()->create();
    $admin = User::factory()->admin()->create();

    $manager = User::factory()->create();
    $manager->locations()->attach($location, ['can_view' => true, 'can_inspect' => true]);

    $viewOnlyManager = User::factory()->create();
    $viewOnlyManager->locations()->attach($location, ['can_view' => true, 'can_inspect' => false]);

    $inactiveManager = User::factory()->inactive()->create();
    $inactiveManager->locations()->attach($location, ['can_view' => true, 'can_inspect' => true]);

    $inspection = Inspection::factory()->create(['user_id' => $submitter->id, 'location_id' => $location->id]);
    $question = InspectionQuestion::factory()->create(['inspection_id' => $inspection->id]);

    Livewire::actingAs($submitter)
        ->test(InspectionForm::class, ['inspection' => $inspection])
        ->set("answers.{$question->id}.answer", 'yes')
        ->call('submit');

    Notification::assertSentTo([$manager, $director], ReportSubmitted::class);
    Notification::assertNotSentTo([$submitter, $inactiveDirector, $admin, $viewOnlyManager, $inactiveManager], ReportSubmitted::class);

    // The email and the in-app notification wait in the queue.
    expect(new ReportSubmitted($inspection))->toBeInstanceOf(ShouldQueue::class);
});

test("saving a draft does not change the facility's version, submitting does", function () {
    $user = User::factory()->regionalDirector()->create();
    $inspection = Inspection::factory()->create(['user_id' => $user->id]);
    $question = InspectionQuestion::factory()->create(['inspection_id' => $inspection->id]);

    $location = $inspection->location;
    $versionBefore = $location->updated_at;

    $this->travel(5)->minutes();

    $component = Livewire::actingAs($user)
        ->test(InspectionForm::class, ['inspection' => $inspection])
        ->set("answers.{$question->id}.answer", 'yes')
        ->set('additionalNotes', 'Checked the back door')
        ->call('saveDraft');

    expect($location->refresh()->updated_at->equalTo($versionBefore))->toBeTrue();

    $component->call('submit');

    expect($location->refresh()->updated_at->greaterThan($versionBefore))->toBeTrue();
});
