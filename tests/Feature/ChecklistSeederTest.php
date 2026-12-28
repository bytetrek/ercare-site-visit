<?php

use App\Models\ChecklistQuestion;
use App\Models\ChecklistSection;
use Database\Seeders\ChecklistSeeder;

test('the seven checklist sections are seeded in order', function () {
    $this->seed(ChecklistSeeder::class);

    $sectionKeys = ChecklistSection::orderBy('sort_order')->pluck('section_key')->all();

    expect($sectionKeys)->toBe([
        'facilities',
        'emergency_center',
        'pharmacy',
        'lab',
        'radiology',
        'documentation',
        'education',
    ]);
});

test('each section gets its top-level questions', function (string $sectionKey, int $expectedQuestions) {
    $this->seed(ChecklistSeeder::class);

    $section = ChecklistSection::where('section_key', $sectionKey)->first();

    expect($section->questions()->count())->toBe($expectedQuestions);
})->with([
    ['facilities', 21],
    ['emergency_center', 15],
    ['pharmacy', 8],
    ['lab', 9],
    ['radiology', 15],
    ['documentation', 9],
    ['education', 6],
]);

test('sub-items are seeded under their question, in order', function () {
    $this->seed(ChecklistSeeder::class);

    $question = ChecklistQuestion::where('text', 'No unauthorized equipment')->first();

    $subQuestions = $question->subQuestions()->pluck('text')->all();

    expect($subQuestions)->toBe([
        'Box fans',
        'Space heaters',
        'Extension cords/temporary wiring only',
    ]);
});

test('education is info only and the other sections create issues', function () {
    $this->seed(ChecklistSeeder::class);

    $education = ChecklistSection::where('section_key', 'education')->first();
    $pharmacy = ChecklistSection::where('section_key', 'pharmacy')->first();

    expect($education->default_answer)->toBe('no');
    expect($pharmacy->default_answer)->toBe('yes');

    $educationIssueQuestions = ChecklistQuestion::where('checklist_section_id', $education->id)
        ->where('creates_issue', true)
        ->count();

    $otherInfoOnlyQuestions = ChecklistQuestion::where('checklist_section_id', '!=', $education->id)
        ->where('creates_issue', false)
        ->count();

    expect($educationIssueQuestions)->toBe(0);
    expect($otherInfoOnlyQuestions)->toBe(0);
});

test('running the seeder twice adds nothing and keeps admin edits', function () {
    $this->seed(ChecklistSeeder::class);

    $sectionCount = ChecklistSection::count();
    $questionCount = ChecklistQuestion::count();

    ChecklistQuestion::where('text', 'Doors operational')->update(['text' => 'All doors work']);

    $this->seed(ChecklistSeeder::class);

    expect(ChecklistSection::count())->toBe($sectionCount);
    expect(ChecklistQuestion::count())->toBe($questionCount);
    expect(ChecklistQuestion::where('text', 'All doors work')->count())->toBe(1);
    expect(ChecklistQuestion::where('text', 'Doors operational')->count())->toBe(0);
});
