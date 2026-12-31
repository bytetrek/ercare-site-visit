<?php

use App\Models\Inspection;
use App\Models\InspectionQuestion;
use App\Models\Issue;
use App\Models\Location;
use App\Models\User;
use Database\Seeders\ChecklistSeeder;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Support\Facades\Notification;

test('it creates submitted reports with issues', function () {
    Notification::fake();

    Location::factory()->count(4)->create();
    User::factory()->count(2)->create();
    $this->seed(ChecklistSeeder::class);

    $this->seed(DemoDataSeeder::class);

    // 12 reports, all submitted and fully answered.
    expect(Inspection::count())->toBe(12);
    expect(Inspection::where('status', 'draft')->count())->toBe(0);
    expect(Inspection::whereNull('submitted_at')->count())->toBe(0);
    expect(InspectionQuestion::whereNull('answer')->whereDoesntHave('subQuestions')->count())->toBe(0);

    // One issue for each "No" answer that creates an issue; some are resolved.
    $noAnswerCount = InspectionQuestion::where('answer', 'no')->where('creates_issue', true)->count();

    expect(Issue::count())->toBe($noAnswerCount);
    expect(Issue::where('status', 'open')->count())->toBeGreaterThan(0);
    expect(Issue::where('status', 'resolved')->count())->toBeGreaterThan(0);

    // A report is open when it has an open issue, otherwise closed.
    $openReportsWithoutOpenIssue = Inspection::where('status', 'open')
        ->whereDoesntHave('issues', function ($issues) {
            $issues->where('status', 'open');
        })
        ->count();

    $closedReportsWithOpenIssue = Inspection::where('status', 'closed')
        ->whereHas('issues', function ($issues) {
            $issues->where('status', 'open');
        })
        ->count();

    expect($openReportsWithoutOpenIssue)->toBe(0);
    expect($closedReportsWithOpenIssue)->toBe(0);

    Notification::assertNothingSent();
});

test('it gives the dashboard an overdue issue and a facility due for inspection', function () {
    $visitedFacility = Location::factory()->create(['name' => 'Austin']);
    $dueFacility = Location::factory()->create(['name' => 'Bryan']);
    Location::factory()->create(['name' => 'Conroe']);
    Location::factory()->create(['name' => 'Dallas']);
    User::factory()->create();
    $this->seed(ChecklistSeeder::class);

    // Austin already has a real report from this week, so it can't be the "due" one.
    Inspection::factory()->closed()->create([
        'location_id' => $visitedFacility->id,
        'inspection_date' => today()->subDays(2),
    ]);

    $this->seed(DemoDataSeeder::class);

    $overdueIssueCount = Issue::where('status', 'open')
        ->where('created_at', '<', now()->subDays(30))
        ->count();

    expect($overdueIssueCount)->toBeGreaterThan(0);

    // Bryan, the next facility by name, was visited, but not in the last 30 days.
    $recentVisitCount = Inspection::where('location_id', $dueFacility->id)
        ->whereDate('inspection_date', '>=', today()->subDays(30))
        ->count();

    expect(Inspection::where('location_id', $dueFacility->id)->count())->toBeGreaterThan(0);
    expect($recentVisitCount)->toBe(0);
});

test('it does nothing in production', function () {
    Location::factory()->create();
    User::factory()->create();
    $this->seed(ChecklistSeeder::class);

    $this->app['env'] = 'production';

    // --force: without it, db:seed asks "are you sure?" in production.
    $this->artisan('db:seed', ['--class' => DemoDataSeeder::class, '--force' => true]);

    expect(Inspection::count())->toBe(0);
    expect(Issue::count())->toBe(0);
});
