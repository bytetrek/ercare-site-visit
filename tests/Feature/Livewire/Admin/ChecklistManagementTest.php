<?php

use App\Livewire\Admin\ChecklistManagement;
use App\Models\ChecklistQuestion;
use App\Models\ChecklistSection;
use App\Models\User;
use Livewire\Livewire;

test('admins can open the checklist page', function () {
    // Load the page itself, not its loading skeleton.
    Livewire::withoutLazyLoading();

    $admin = User::factory()->admin()->create();
    $section = ChecklistSection::factory()->create(['section_name' => 'Pharmacy']);
    ChecklistQuestion::factory()->create([
        'checklist_section_id' => $section->id,
        'text' => 'Daily narcotic count performed',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.checklist'))
        ->assertOk()
        ->assertSee('Inspection checklist')
        ->assertSee('Pharmacy')
        ->assertSee('Daily narcotic count performed');
});

test('non-admins cannot open the checklist page', function () {
    $manager = User::factory()->create();

    $this->actingAs($manager)
        ->get(route('admin.checklist'))
        ->assertForbidden();
});

test('checklist actions are forbidden for non-admins', function () {
    $manager = User::factory()->create();
    $question = ChecklistQuestion::factory()->create();

    Livewire::actingAs($manager)
        ->test(ChecklistManagement::class)
        ->call('retireQuestion', $question->id)
        ->assertForbidden();

    expect($question->refresh()->is_active)->toBeTrue();
});

test('the page counts the questions answered on each new inspection', function () {
    $admin = User::factory()->admin()->create();
    $section = ChecklistSection::factory()->create();

    // A plain question: counts as 1.
    ChecklistQuestion::factory()->create(['checklist_section_id' => $section->id, 'sort_order' => 1]);

    // A group with 2 active sub-items and 1 retired: counts as 2.
    $group = ChecklistQuestion::factory()->create(['checklist_section_id' => $section->id, 'sort_order' => 2]);
    ChecklistQuestion::factory()->create(['checklist_section_id' => $section->id, 'parent_id' => $group->id, 'sort_order' => 1]);
    ChecklistQuestion::factory()->create(['checklist_section_id' => $section->id, 'parent_id' => $group->id, 'sort_order' => 2]);
    ChecklistQuestion::factory()->create(['checklist_section_id' => $section->id, 'parent_id' => $group->id, 'sort_order' => 3, 'is_active' => false]);

    // A retired question: counts as 0.
    ChecklistQuestion::factory()->create(['checklist_section_id' => $section->id, 'sort_order' => 3, 'is_active' => false]);

    Livewire::actingAs($admin)
        ->test(ChecklistManagement::class)
        ->assertViewHas('totalQuestions', 3)
        ->assertViewHas('questionCounts', [$section->id => 3])
        ->assertViewHas('retiredCounts', [$section->id => 2]);
});

test('admins can add a question at the bottom of a section', function () {
    $admin = User::factory()->admin()->create();
    $section = ChecklistSection::factory()->create();
    ChecklistQuestion::factory()->create(['checklist_section_id' => $section->id, 'sort_order' => 4]);

    Livewire::actingAs($admin)
        ->test(ChecklistManagement::class)
        ->call('addQuestion', $section->id, '  Hand sanitizer stocked  ');

    $this->assertDatabaseHas('checklist_questions', [
        'checklist_section_id' => $section->id,
        'parent_id' => null,
        'text' => 'Hand sanitizer stocked',
        'creates_issue' => true,
        'is_active' => true,
        'sort_order' => 5,
    ]);
});

test('a new question is info only in a section where "no" is the normal answer', function () {
    $admin = User::factory()->admin()->create();
    $section = ChecklistSection::factory()->create(['default_answer' => 'no']);

    Livewire::actingAs($admin)
        ->test(ChecklistManagement::class)
        ->call('addQuestion', $section->id, 'Any questions about triage?');

    $this->assertDatabaseHas('checklist_questions', [
        'text' => 'Any questions about triage?',
        'creates_issue' => false,
    ]);
});

test('admins can add a sub-item under a question', function () {
    $admin = User::factory()->admin()->create();
    $question = ChecklistQuestion::factory()->create();

    Livewire::actingAs($admin)
        ->test(ChecklistManagement::class)
        ->call('addSubQuestion', $question->id, 'First sub-item')
        ->call('addSubQuestion', $question->id, 'Second sub-item');

    $this->assertDatabaseHas('checklist_questions', [
        'checklist_section_id' => $question->checklist_section_id,
        'parent_id' => $question->id,
        'text' => 'First sub-item',
        'sort_order' => 1,
    ]);
    $this->assertDatabaseHas('checklist_questions', [
        'parent_id' => $question->id,
        'text' => 'Second sub-item',
        'sort_order' => 2,
    ]);
});

test('a sub-item cannot get its own sub-items', function () {
    $admin = User::factory()->admin()->create();
    $question = ChecklistQuestion::factory()->create();
    $subQuestion = ChecklistQuestion::factory()->create([
        'checklist_section_id' => $question->checklist_section_id,
        'parent_id' => $question->id,
    ]);

    Livewire::actingAs($admin)
        ->test(ChecklistManagement::class)
        ->call('addSubQuestion', $subQuestion->id, 'Too deep');

    $this->assertDatabaseMissing('checklist_questions', ['text' => 'Too deep']);
});

test('admins can reword a question', function () {
    $admin = User::factory()->admin()->create();
    $question = ChecklistQuestion::factory()->create(['text' => 'Doors operational']);

    Livewire::actingAs($admin)
        ->test(ChecklistManagement::class)
        ->call('rewordQuestion', $question->id, ' All doors work ');

    expect($question->refresh()->text)->toBe('All doors work');
});

test('question text is required and at most 255 characters', function (string $text) {
    $admin = User::factory()->admin()->create();
    $question = ChecklistQuestion::factory()->create(['text' => 'Doors operational']);

    Livewire::actingAs($admin)
        ->test(ChecklistManagement::class)
        ->call('addQuestion', $question->checklist_section_id, $text)
        ->call('addSubQuestion', $question->id, $text)
        ->call('rewordQuestion', $question->id, $text);

    expect(ChecklistQuestion::count())->toBe(1);
    expect($question->refresh()->text)->toBe('Doors operational');
})->with([
    'empty' => '',
    'only spaces' => '   ',
    'too long' => str_repeat('a', 256),
]);

test('moving a question swaps it with its nearest active neighbour', function () {
    $admin = User::factory()->admin()->create();
    $section = ChecklistSection::factory()->create();
    $first = ChecklistQuestion::factory()->create(['checklist_section_id' => $section->id, 'sort_order' => 1]);
    $retired = ChecklistQuestion::factory()->create(['checklist_section_id' => $section->id, 'sort_order' => 2, 'is_active' => false]);
    $third = ChecklistQuestion::factory()->create(['checklist_section_id' => $section->id, 'sort_order' => 3]);

    Livewire::actingAs($admin)
        ->test(ChecklistManagement::class)
        ->call('moveQuestion', $third->id, 'up');

    // The retired question in between is skipped and keeps its place.
    expect($third->refresh()->sort_order)->toBe(1);
    expect($first->refresh()->sort_order)->toBe(3);
    expect($retired->refresh()->sort_order)->toBe(2);

    Livewire::actingAs($admin)
        ->test(ChecklistManagement::class)
        ->call('moveQuestion', $third->id, 'down');

    expect($third->refresh()->sort_order)->toBe(3);
    expect($first->refresh()->sort_order)->toBe(1);
});

test('moving the first question up or the last question down changes nothing', function () {
    $admin = User::factory()->admin()->create();
    $section = ChecklistSection::factory()->create();
    $first = ChecklistQuestion::factory()->create(['checklist_section_id' => $section->id, 'sort_order' => 1]);
    $last = ChecklistQuestion::factory()->create(['checklist_section_id' => $section->id, 'sort_order' => 2]);

    Livewire::actingAs($admin)
        ->test(ChecklistManagement::class)
        ->call('moveQuestion', $first->id, 'up')
        ->call('moveQuestion', $last->id, 'down');

    expect($first->refresh()->sort_order)->toBe(1);
    expect($last->refresh()->sort_order)->toBe(2);
});

test('a sub-item only moves within its own parent', function () {
    $admin = User::factory()->admin()->create();
    $section = ChecklistSection::factory()->create();
    $firstGroup = ChecklistQuestion::factory()->create(['checklist_section_id' => $section->id, 'sort_order' => 1]);
    $secondGroup = ChecklistQuestion::factory()->create(['checklist_section_id' => $section->id, 'sort_order' => 2]);
    $subQuestionOfFirst = ChecklistQuestion::factory()->create(['checklist_section_id' => $section->id, 'parent_id' => $firstGroup->id, 'sort_order' => 1]);
    $subQuestionOfSecond = ChecklistQuestion::factory()->create(['checklist_section_id' => $section->id, 'parent_id' => $secondGroup->id, 'sort_order' => 2]);

    // The only sub-item with a higher sort_order belongs to another parent, so nothing moves.
    Livewire::actingAs($admin)
        ->test(ChecklistManagement::class)
        ->call('moveQuestion', $subQuestionOfFirst->id, 'down');

    expect($subQuestionOfFirst->refresh()->sort_order)->toBe(1);
    expect($subQuestionOfSecond->refresh()->sort_order)->toBe(2);
    expect($firstGroup->refresh()->sort_order)->toBe(1);
    expect($secondGroup->refresh()->sort_order)->toBe(2);
});

test('admins can switch a question between creates issue and info only', function () {
    $admin = User::factory()->admin()->create();
    $question = ChecklistQuestion::factory()->create(['creates_issue' => true]);

    $component = Livewire::actingAs($admin)->test(ChecklistManagement::class);

    $component->call('toggleCreatesIssue', $question->id);
    expect($question->refresh()->creates_issue)->toBeFalse();

    $component->call('toggleCreatesIssue', $question->id);
    expect($question->refresh()->creates_issue)->toBeTrue();
});

test('admins can retire and restore a question', function () {
    $admin = User::factory()->admin()->create();
    $section = ChecklistSection::factory()->create();
    $question = ChecklistQuestion::factory()->create(['checklist_section_id' => $section->id, 'sort_order' => 1]);
    ChecklistQuestion::factory()->create(['checklist_section_id' => $section->id, 'sort_order' => 2]);

    $component = Livewire::actingAs($admin)->test(ChecklistManagement::class);

    $component->call('retireQuestion', $question->id);
    expect($question->refresh()->is_active)->toBeFalse();

    $component->call('restoreQuestion', $question->id);
    expect($question->refresh()->is_active)->toBeTrue();
});

test('the last question of a section cannot be retired', function () {
    $admin = User::factory()->admin()->create();
    $section = ChecklistSection::factory()->create();
    $lastQuestion = ChecklistQuestion::factory()->create(['checklist_section_id' => $section->id, 'sort_order' => 1]);
    ChecklistQuestion::factory()->create(['checklist_section_id' => $section->id, 'sort_order' => 2, 'is_active' => false]);

    // A question in another section does not count.
    ChecklistQuestion::factory()->create();

    Livewire::actingAs($admin)
        ->test(ChecklistManagement::class)
        ->call('retireQuestion', $lastQuestion->id);

    expect($lastQuestion->refresh()->is_active)->toBeTrue();
});

test('the last sub-item of a group can be retired, because its parent is still a question', function () {
    $admin = User::factory()->admin()->create();
    $question = ChecklistQuestion::factory()->create();
    $subQuestion = ChecklistQuestion::factory()->create([
        'checklist_section_id' => $question->checklist_section_id,
        'parent_id' => $question->id,
    ]);

    Livewire::actingAs($admin)
        ->test(ChecklistManagement::class)
        ->call('retireQuestion', $subQuestion->id);

    expect($subQuestion->refresh()->is_active)->toBeFalse();
});
