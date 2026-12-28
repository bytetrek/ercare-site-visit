<?php

namespace App\Livewire\Inspections;

use App\Models\ChecklistSection;
use App\Models\Inspection;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The read-only report of a submitted inspection.
 */
#[Title('Inspection report')]
class InspectionReview extends Component
{
    public Inspection $inspection;

    public function mount(Inspection $inspection): void
    {
        $this->inspection = $inspection;

        $user = Auth::user();

        // A draft is only for its own evaluator, who is sent to the form.
        if ($inspection->status === 'draft') {
            abort_unless($inspection->user_id === $user->id, 403);

            $this->redirectRoute('inspections.edit', $inspection);

            return;
        }

        abort_unless($user->canView($inspection->location), 403);
    }

    public function render(): View
    {
        // Everything the page shows, loaded in one go.
        $this->inspection->load(['location', 'user', 'issues', 'questions.subQuestions']);

        $checklistSections = ChecklistSection::orderBy('sort_order')->get();
        $questionsBySection = $this->inspection->questions->groupBy('checklist_section_id');

        // The questions whose "No" answer created an issue.
        $issueQuestionIds = $this->inspection->issues->pluck('inspection_question_id')->all();

        $sections = [];
        $counts = ['yes' => 0, 'no' => 0, 'na' => 0];

        foreach ($checklistSections as $checklistSection) {
            $sectionQuestions = $questionsBySection->get($checklistSection->id);

            // A section with no questions in this inspection is not shown.
            if ($sectionQuestions === null) {
                continue;
            }

            // The rows of the section: a group heading or an answered question.
            $rows = [];
            $number = 0;

            foreach ($sectionQuestions as $question) {
                $number = $number + 1;

                $rows[] = [
                    'id' => $question->id,
                    'number' => (string) $number,
                    'text' => $question->text,
                    'answer' => $question->answer,
                    'explanation' => $question->explanation,
                    'isGroup' => $question->subQuestions->isNotEmpty(),
                    'isSub' => false,
                    'createdIssue' => in_array($question->id, $issueQuestionIds),
                ];

                $subNumber = 0;

                foreach ($question->subQuestions as $subQuestion) {
                    $subNumber = $subNumber + 1;

                    $rows[] = [
                        'id' => $subQuestion->id,
                        'number' => $number.'.'.$subNumber,
                        'text' => $subQuestion->text,
                        'answer' => $subQuestion->answer,
                        'explanation' => $subQuestion->explanation,
                        'isGroup' => false,
                        'isSub' => true,
                        'createdIssue' => in_array($subQuestion->id, $issueQuestionIds),
                    ];
                }
            }

            $issueCount = 0;

            foreach ($rows as $row) {
                if ($row['isGroup']) {
                    continue;
                }

                $counts[$row['answer']] = $counts[$row['answer']] + 1;

                if ($row['createdIssue']) {
                    $issueCount = $issueCount + 1;
                }
            }

            $sections[] = [
                'id' => $checklistSection->id,
                'name' => $checklistSection->section_name,
                'issueCount' => $issueCount,
                'rows' => $rows,
            ];
        }

        $openIssueCount = $this->inspection->issues->where('status', 'open')->count();

        // How each answer is shown: its label and its colour.
        $answerLabels = ['yes' => __('Yes'), 'no' => __('No'), 'na' => __('N/A')];
        $answerColors = ['yes' => 'emerald', 'no' => 'zinc', 'na' => 'zinc'];

        return view('livewire.inspections.inspection-review', [
            'sections' => $sections,
            'counts' => $counts,
            'openIssueCount' => $openIssueCount,
            'answerLabels' => $answerLabels,
            'answerColors' => $answerColors,
        ]);
    }
}
