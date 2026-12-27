<?php

use App\Livewire\Admin\ChecklistManagement;
use App\Models\TemplateItem;
use App\Models\TemplateSection;
use App\Models\User;
use Livewire\Livewire;

test('admins can open the checklist page', function () {
    // Load the page itself, not its loading skeleton.
    Livewire::withoutLazyLoading();

    $admin = User::factory()->admin()->create();
    $section = TemplateSection::factory()->create(['section_name' => 'Pharmacy']);
    TemplateItem::factory()->create([
        'template_section_id' => $section->id,
        'measure_text' => 'Daily narcotic count performed',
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
    $item = TemplateItem::factory()->create();

    Livewire::actingAs($manager)
        ->test(ChecklistManagement::class)
        ->call('retireQuestion', $item->id)
        ->assertForbidden();

    expect($item->refresh()->is_active)->toBeTrue();
});

test('the page counts the questions answered on each new inspection', function () {
    $admin = User::factory()->admin()->create();
    $section = TemplateSection::factory()->create();

    // A plain question: counts as 1.
    TemplateItem::factory()->create(['template_section_id' => $section->id, 'sort_order' => 1]);

    // A group with 2 active sub-items and 1 retired: counts as 2.
    $group = TemplateItem::factory()->create(['template_section_id' => $section->id, 'sort_order' => 2]);
    TemplateItem::factory()->create(['template_section_id' => $section->id, 'parent_item_id' => $group->id, 'sort_order' => 1]);
    TemplateItem::factory()->create(['template_section_id' => $section->id, 'parent_item_id' => $group->id, 'sort_order' => 2]);
    TemplateItem::factory()->create(['template_section_id' => $section->id, 'parent_item_id' => $group->id, 'sort_order' => 3, 'is_active' => false]);

    // A retired question: counts as 0.
    TemplateItem::factory()->create(['template_section_id' => $section->id, 'sort_order' => 3, 'is_active' => false]);

    Livewire::actingAs($admin)
        ->test(ChecklistManagement::class)
        ->assertViewHas('totalQuestions', 3)
        ->assertViewHas('questionCounts', [$section->id => 3])
        ->assertViewHas('retiredCounts', [$section->id => 2]);
});

test('admins can add a question at the bottom of a section', function () {
    $admin = User::factory()->admin()->create();
    $section = TemplateSection::factory()->create();
    TemplateItem::factory()->create(['template_section_id' => $section->id, 'sort_order' => 4]);

    Livewire::actingAs($admin)
        ->test(ChecklistManagement::class)
        ->call('addQuestion', $section->id, '  Hand sanitizer stocked  ');

    $this->assertDatabaseHas('template_items', [
        'template_section_id' => $section->id,
        'parent_item_id' => null,
        'measure_text' => 'Hand sanitizer stocked',
        'creates_issue' => true,
        'is_active' => true,
        'sort_order' => 5,
    ]);
});

test('a new question is info only in a section where "no" is the normal answer', function () {
    $admin = User::factory()->admin()->create();
    $section = TemplateSection::factory()->create(['default_answer' => 'no']);

    Livewire::actingAs($admin)
        ->test(ChecklistManagement::class)
        ->call('addQuestion', $section->id, 'Any questions about triage?');

    $this->assertDatabaseHas('template_items', [
        'measure_text' => 'Any questions about triage?',
        'creates_issue' => false,
    ]);
});

test('admins can add a sub-item under a question', function () {
    $admin = User::factory()->admin()->create();
    $question = TemplateItem::factory()->create();

    Livewire::actingAs($admin)
        ->test(ChecklistManagement::class)
        ->call('addSubItem', $question->id, 'First sub-item')
        ->call('addSubItem', $question->id, 'Second sub-item');

    $this->assertDatabaseHas('template_items', [
        'template_section_id' => $question->template_section_id,
        'parent_item_id' => $question->id,
        'measure_text' => 'First sub-item',
        'sort_order' => 1,
    ]);
    $this->assertDatabaseHas('template_items', [
        'parent_item_id' => $question->id,
        'measure_text' => 'Second sub-item',
        'sort_order' => 2,
    ]);
});

test('a sub-item cannot get its own sub-items', function () {
    $admin = User::factory()->admin()->create();
    $question = TemplateItem::factory()->create();
    $subItem = TemplateItem::factory()->create([
        'template_section_id' => $question->template_section_id,
        'parent_item_id' => $question->id,
    ]);

    Livewire::actingAs($admin)
        ->test(ChecklistManagement::class)
        ->call('addSubItem', $subItem->id, 'Too deep');

    $this->assertDatabaseMissing('template_items', ['measure_text' => 'Too deep']);
});

test('admins can reword a question', function () {
    $admin = User::factory()->admin()->create();
    $item = TemplateItem::factory()->create(['measure_text' => 'Doors operational']);

    Livewire::actingAs($admin)
        ->test(ChecklistManagement::class)
        ->call('rewordQuestion', $item->id, ' All doors work ');

    expect($item->refresh()->measure_text)->toBe('All doors work');
});

test('question text is required and at most 255 characters', function (string $text) {
    $admin = User::factory()->admin()->create();
    $item = TemplateItem::factory()->create(['measure_text' => 'Doors operational']);

    Livewire::actingAs($admin)
        ->test(ChecklistManagement::class)
        ->call('addQuestion', $item->template_section_id, $text)
        ->call('addSubItem', $item->id, $text)
        ->call('rewordQuestion', $item->id, $text);

    expect(TemplateItem::count())->toBe(1);
    expect($item->refresh()->measure_text)->toBe('Doors operational');
})->with([
    'empty' => '',
    'only spaces' => '   ',
    'too long' => str_repeat('a', 256),
]);

test('moving a question swaps it with its nearest active neighbour', function () {
    $admin = User::factory()->admin()->create();
    $section = TemplateSection::factory()->create();
    $first = TemplateItem::factory()->create(['template_section_id' => $section->id, 'sort_order' => 1]);
    $retired = TemplateItem::factory()->create(['template_section_id' => $section->id, 'sort_order' => 2, 'is_active' => false]);
    $third = TemplateItem::factory()->create(['template_section_id' => $section->id, 'sort_order' => 3]);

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
    $section = TemplateSection::factory()->create();
    $first = TemplateItem::factory()->create(['template_section_id' => $section->id, 'sort_order' => 1]);
    $last = TemplateItem::factory()->create(['template_section_id' => $section->id, 'sort_order' => 2]);

    Livewire::actingAs($admin)
        ->test(ChecklistManagement::class)
        ->call('moveQuestion', $first->id, 'up')
        ->call('moveQuestion', $last->id, 'down');

    expect($first->refresh()->sort_order)->toBe(1);
    expect($last->refresh()->sort_order)->toBe(2);
});

test('a sub-item only moves within its own parent', function () {
    $admin = User::factory()->admin()->create();
    $section = TemplateSection::factory()->create();
    $firstGroup = TemplateItem::factory()->create(['template_section_id' => $section->id, 'sort_order' => 1]);
    $secondGroup = TemplateItem::factory()->create(['template_section_id' => $section->id, 'sort_order' => 2]);
    $subItemOfFirst = TemplateItem::factory()->create(['template_section_id' => $section->id, 'parent_item_id' => $firstGroup->id, 'sort_order' => 1]);
    $subItemOfSecond = TemplateItem::factory()->create(['template_section_id' => $section->id, 'parent_item_id' => $secondGroup->id, 'sort_order' => 2]);

    // The only sub-item with a higher sort_order belongs to another parent, so nothing moves.
    Livewire::actingAs($admin)
        ->test(ChecklistManagement::class)
        ->call('moveQuestion', $subItemOfFirst->id, 'down');

    expect($subItemOfFirst->refresh()->sort_order)->toBe(1);
    expect($subItemOfSecond->refresh()->sort_order)->toBe(2);
    expect($firstGroup->refresh()->sort_order)->toBe(1);
    expect($secondGroup->refresh()->sort_order)->toBe(2);
});

test('admins can switch a question between creates issue and info only', function () {
    $admin = User::factory()->admin()->create();
    $item = TemplateItem::factory()->create(['creates_issue' => true]);

    $component = Livewire::actingAs($admin)->test(ChecklistManagement::class);

    $component->call('toggleCreatesIssue', $item->id);
    expect($item->refresh()->creates_issue)->toBeFalse();

    $component->call('toggleCreatesIssue', $item->id);
    expect($item->refresh()->creates_issue)->toBeTrue();
});

test('admins can retire and restore a question', function () {
    $admin = User::factory()->admin()->create();
    $section = TemplateSection::factory()->create();
    $item = TemplateItem::factory()->create(['template_section_id' => $section->id, 'sort_order' => 1]);
    TemplateItem::factory()->create(['template_section_id' => $section->id, 'sort_order' => 2]);

    $component = Livewire::actingAs($admin)->test(ChecklistManagement::class);

    $component->call('retireQuestion', $item->id);
    expect($item->refresh()->is_active)->toBeFalse();

    $component->call('restoreQuestion', $item->id);
    expect($item->refresh()->is_active)->toBeTrue();
});

test('the last question of a section cannot be retired', function () {
    $admin = User::factory()->admin()->create();
    $section = TemplateSection::factory()->create();
    $lastQuestion = TemplateItem::factory()->create(['template_section_id' => $section->id, 'sort_order' => 1]);
    TemplateItem::factory()->create(['template_section_id' => $section->id, 'sort_order' => 2, 'is_active' => false]);

    // A question in another section does not count.
    TemplateItem::factory()->create();

    Livewire::actingAs($admin)
        ->test(ChecklistManagement::class)
        ->call('retireQuestion', $lastQuestion->id);

    expect($lastQuestion->refresh()->is_active)->toBeTrue();
});

test('the last sub-item of a group can be retired, because its parent is still a question', function () {
    $admin = User::factory()->admin()->create();
    $question = TemplateItem::factory()->create();
    $subItem = TemplateItem::factory()->create([
        'template_section_id' => $question->template_section_id,
        'parent_item_id' => $question->id,
    ]);

    Livewire::actingAs($admin)
        ->test(ChecklistManagement::class)
        ->call('retireQuestion', $subItem->id);

    expect($subItem->refresh()->is_active)->toBeFalse();
});
