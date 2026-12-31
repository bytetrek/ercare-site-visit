<?php

namespace Database\Seeders;

use App\Models\ChecklistQuestion;
use App\Models\ChecklistSection;
use App\Models\Inspection;
use App\Models\InspectionQuestion;
use App\Models\Issue;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    /**
     * Fill a local database with 12 submitted reports from the last 3 months,
     * so the dashboard and the lists have something to show.
     *
     * For a developer's computer only. It is not called from DatabaseSeeder:
     *   php artisan db:seed --class=DemoDataSeeder
     * Running it again adds 12 more reports. It sends no emails or notifications.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command->warn('DemoDataSeeder does not run in production. Nothing was created.');

            return;
        }

        $facilities = Location::where('is_active', true)->orderBy('name')->get();
        $evaluators = User::where('is_active', true)->orderBy('id')->get();
        $checklistQuestionCount = ChecklistQuestion::where('is_active', true)->count();

        if ($facilities->isEmpty() || $evaluators->isEmpty() || $checklistQuestionCount === 0) {
            $this->command->warn('DemoDataSeeder needs facilities, users and the checklist. Run "php artisan db:seed" first.');

            return;
        }

        // One facility only gets old visits, so the dashboard has a facility that is
        // "due for inspection". It is the first one with no submitted visit in the
        // last 30 days. Recent visits go to the other facilities.
        $dueFacility = Location::where('is_active', true)
            ->whereDoesntHave('inspections', function ($inspections) {
                $inspections->whereIn('status', ['open', 'closed'])
                    ->whereDate('inspection_date', '>=', today()->subDays(30));
            })
            ->orderBy('name')
            ->first();

        $recentFacilities = [];

        foreach ($facilities as $facility) {
            if ($dueFacility === null || $facility->id !== $dueFacility->id) {
                $recentFacilities[] = $facility;
            }
        }

        if ($dueFacility === null) {
            $this->command->warn('Every facility already has a recent visit, so none will show as "due for inspection".');
        }

        // With only one facility there is no other one to give the recent visits to.
        if (count($recentFacilities) === 0) {
            $recentFacilities = $facilities->all();
        }

        // The 12 visits, oldest first.
        // noCount       = how many questions are answered "No" (each one becomes an issue)
        // resolvedCount = how many of those issues are already resolved
        // The visits 55 and 41 days ago keep open issues: those are the "overdue" ones.
        $visits = [
            ['daysAgo' => 85, 'noCount' => 3, 'resolvedCount' => 3],
            ['daysAgo' => 78, 'noCount' => 2, 'resolvedCount' => 2],
            ['daysAgo' => 70, 'noCount' => 0, 'resolvedCount' => 0],
            ['daysAgo' => 62, 'noCount' => 4, 'resolvedCount' => 4],
            ['daysAgo' => 55, 'noCount' => 3, 'resolvedCount' => 1],
            ['daysAgo' => 48, 'noCount' => 2, 'resolvedCount' => 2],
            ['daysAgo' => 41, 'noCount' => 5, 'resolvedCount' => 3],
            ['daysAgo' => 36, 'noCount' => 1, 'resolvedCount' => 1],
            ['daysAgo' => 27, 'noCount' => 3, 'resolvedCount' => 1],
            ['daysAgo' => 19, 'noCount' => 0, 'resolvedCount' => 0],
            ['daysAgo' => 11, 'noCount' => 4, 'resolvedCount' => 0],
            ['daysAgo' => 4, 'noCount' => 2, 'resolvedCount' => 1],
        ];

        foreach ($visits as $position => $visit) {
            // Take the facilities and the evaluators in turn.
            if ($visit['daysAgo'] > 30) {
                $facility = $facilities[$position % $facilities->count()];
            } else {
                $facility = $recentFacilities[$position % count($recentFacilities)];
            }

            $evaluator = $evaluators[$position % $evaluators->count()];

            $this->createReport($position, $visit, $facility, $evaluator);
        }
    }

    /**
     * Create one submitted report: the inspection, its answers and its issues.
     *
     * @param  array{daysAgo: int, noCount: int, resolvedCount: int}  $visit
     */
    private function createReport(int $position, array $visit, Location $facility, User $evaluator): void
    {
        $visitDate = today()->subDays($visit['daysAgo']);
        $submittedAt = $visitDate->copy()->setTime(15, 0);

        // The issues of this demo report are resolved two days after the visit.
        $resolvedAt = $submittedAt->copy()->addDays(2);

        $inspection = new Inspection([
            'location_id' => $facility->id,
            'user_id' => $evaluator->id,
            'inspection_date' => $visitDate,
            'status' => 'open',
            'submitted_at' => $submittedAt,
        ]);

        // Dated on the visit day, not today.
        $inspection->created_at = $submittedAt;
        $inspection->updated_at = $submittedAt;
        $inspection->save();

        $this->copyChecklist($inspection);

        // The questions that can become an issue. Groups have no answer of their own.
        $questions = InspectionQuestion::with('parent')
            ->where('inspection_id', $inspection->id)
            ->where('creates_issue', true)
            ->whereDoesntHave('subQuestions')
            ->orderBy('id')
            ->get();

        $explanations = [
            'Not in place on the day of the visit.',
            'Out of date. The manager was told.',
            'Needs repair. A work order was opened.',
        ];

        $openIssueCount = 0;

        for ($number = 0; $number < $visit['noCount']; $number++) {
            if ($questions->isEmpty()) {
                break;
            }

            // Pick questions spread over the checklist, different ones for each report.
            $question = $questions[($position * 5 + $number * 11) % $questions->count()];

            // A very short checklist can give the same question twice.
            if ($question->answer === 'no') {
                continue;
            }

            $question->answer = 'no';
            $question->explanation = $explanations[$number % count($explanations)];
            $question->save();

            $description = $question->text;

            if ($question->parent !== null) {
                $description = $question->parent->text.': '.$question->text;
            }

            $issue = new Issue([
                'inspection_id' => $inspection->id,
                'inspection_question_id' => $question->id,
                'location_id' => $facility->id,
                'description' => $description,
                'status' => 'open',
            ]);

            if ($number < $visit['resolvedCount']) {
                $issue->status = 'resolved';
                $issue->resolution_notes = 'Fixed and checked again by the facility manager.';
                $issue->resolved_by = $evaluator->id;
                $issue->resolved_at = $resolvedAt;
            } else {
                $openIssueCount = $openIssueCount + 1;
            }

            $issue->created_at = $submittedAt;
            $issue->updated_at = $submittedAt;
            $issue->save();
        }

        // A report with no open issues is closed, as on the real report page.
        if ($openIssueCount === 0) {
            $inspection->status = 'closed';

            if ($visit['resolvedCount'] > 0) {
                $inspection->closed_at = $resolvedAt;
            } else {
                $inspection->closed_at = $submittedAt;
            }

            $inspection->save();
        }
    }

    /**
     * Copy every active checklist question, and its active sub-questions, into the
     * inspection, the same way StartInspection does. Each question gets its section's
     * normal answer ("Yes", or "No" in Education).
     */
    private function copyChecklist(Inspection $inspection): void
    {
        // The normal answer of each section, keyed by section id.
        $defaultAnswers = ChecklistSection::pluck('default_answer', 'id');

        $checklistQuestions = ChecklistQuestion::with('subQuestions')
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        foreach ($checklistQuestions as $checklistQuestion) {
            $activeSubQuestions = [];

            foreach ($checklistQuestion->subQuestions as $checklistSubQuestion) {
                if ($checklistSubQuestion->is_active) {
                    $activeSubQuestions[] = $checklistSubQuestion;
                }
            }

            // A group has no answer of its own: its sub-questions are answered.
            $answer = $defaultAnswers[$checklistQuestion->checklist_section_id];

            if (count($activeSubQuestions) > 0) {
                $answer = null;
            }

            $question = InspectionQuestion::create([
                'inspection_id' => $inspection->id,
                'checklist_section_id' => $checklistQuestion->checklist_section_id,
                'checklist_question_id' => $checklistQuestion->id,
                'text' => $checklistQuestion->text,
                'creates_issue' => $checklistQuestion->creates_issue,
                'answer' => $answer,
                'sort_order' => $checklistQuestion->sort_order,
            ]);

            foreach ($activeSubQuestions as $checklistSubQuestion) {
                InspectionQuestion::create([
                    'inspection_id' => $inspection->id,
                    'checklist_section_id' => $checklistSubQuestion->checklist_section_id,
                    'checklist_question_id' => $checklistSubQuestion->id,
                    'parent_id' => $question->id,
                    'text' => $checklistSubQuestion->text,
                    'creates_issue' => $checklistSubQuestion->creates_issue,
                    'answer' => $defaultAnswers[$checklistSubQuestion->checklist_section_id],
                    'sort_order' => $checklistSubQuestion->sort_order,
                ]);
            }
        }
    }
}
