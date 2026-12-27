<?php

use App\Models\TemplateItem;
use App\Models\TemplateSection;
use Database\Seeders\TemplateSeeder;

test('the seven checklist sections are seeded in order', function () {
    $this->seed(TemplateSeeder::class);

    $sectionKeys = TemplateSection::orderBy('sort_order')->pluck('section_key')->all();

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
    $this->seed(TemplateSeeder::class);

    $section = TemplateSection::where('section_key', $sectionKey)->first();

    expect($section->items()->count())->toBe($expectedQuestions);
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
    $this->seed(TemplateSeeder::class);

    $question = TemplateItem::where('measure_text', 'No unauthorized equipment')->first();

    $subItems = $question->children()->pluck('measure_text')->all();

    expect($subItems)->toBe([
        'Box fans',
        'Space heaters',
        'Extension cords/temporary wiring only',
    ]);
});

test('education is info only and the other sections create issues', function () {
    $this->seed(TemplateSeeder::class);

    $education = TemplateSection::where('section_key', 'education')->first();
    $pharmacy = TemplateSection::where('section_key', 'pharmacy')->first();

    expect($education->default_answer)->toBe('no');
    expect($pharmacy->default_answer)->toBe('yes');

    $educationIssueQuestions = TemplateItem::where('template_section_id', $education->id)
        ->where('creates_issue', true)
        ->count();

    $otherInfoOnlyQuestions = TemplateItem::where('template_section_id', '!=', $education->id)
        ->where('creates_issue', false)
        ->count();

    expect($educationIssueQuestions)->toBe(0);
    expect($otherInfoOnlyQuestions)->toBe(0);
});

test('running the seeder twice adds nothing and keeps admin edits', function () {
    $this->seed(TemplateSeeder::class);

    $sectionCount = TemplateSection::count();
    $itemCount = TemplateItem::count();

    TemplateItem::where('measure_text', 'Doors operational')->update(['measure_text' => 'All doors work']);

    $this->seed(TemplateSeeder::class);

    expect(TemplateSection::count())->toBe($sectionCount);
    expect(TemplateItem::count())->toBe($itemCount);
    expect(TemplateItem::where('measure_text', 'All doors work')->count())->toBe(1);
    expect(TemplateItem::where('measure_text', 'Doors operational')->count())->toBe(0);
});
