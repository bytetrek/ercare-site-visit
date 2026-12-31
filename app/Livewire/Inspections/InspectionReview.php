<?php

namespace App\Livewire\Inspections;

use App\Enums\UserRole;
use App\Models\ChecklistSection;
use App\Models\Inspection;
use App\Models\Issue;
use App\Models\User;
use App\Notifications\IssueStatusChanged;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The report of a submitted inspection. The answers are read-only;
 * users who can inspect the facility can resolve and reopen its issues.
 */
#[Title('Inspection report')]
class InspectionReview extends Component
{
    public Inspection $inspection;

    /**
     * The resolution notes box of each open issue, keyed by issue id.
     *
     * @var array<int, string>
     */
    public array $issueNotes = [];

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

        // Admins and regional directors can view every facility.
        // A facility manager needs view access to this one.
        $canView = false;

        if ($user->role === UserRole::Admin || $user->role === UserRole::RegionalDirector) {
            $canView = true;
        } else {
            $access = $user->locations()->where('locations.id', $inspection->location_id)->first();

            if ($access !== null) {
                $canView = $access->pivot->can_view;
            }
        }

        abort_unless($canView, 403);

        // Every issue starts with an empty notes box.
        foreach ($inspection->issues as $issue) {
            $this->issueNotes[$issue->id] = '';
        }
    }

    /**
     * The pulse says something changed. Nothing to do here:
     * Livewire renders the report again after any method call.
     */
    #[On('pulse-changed')]
    public function refreshReport(): void {}

    /**
     * Mark one open issue as resolved, then set the report's status to match.
     */
    public function resolveIssue(int $issueId): void
    {
        abort_unless($this->userCanInspect(), 403);

        $issue = $this->inspection->issues()->findOrFail($issueId);

        // Someone else resolved it while this page was open.
        if ($issue->status === 'resolved') {
            Flux::toast(text: __('This issue was already resolved.'));

            return;
        }

        $this->validate([
            'issueNotes.'.$issueId => ['required', 'string', 'max:2000'],
        ], [
            'issueNotes.'.$issueId.'.required' => __('Write the resolution notes before resolving the issue.'),
        ]);

        // The issue and the report's status are saved together: both or none.
        DB::transaction(function () use ($issue) {
            $issue->status = 'resolved';
            $issue->resolution_notes = trim($this->issueNotes[$issue->id]);
            $issue->resolved_by = Auth::id();
            $issue->resolved_at = now();
            $issue->save();

            $this->saveReportStatus();
        });

        $this->issueNotes[$issueId] = '';

        $this->notifyStatusChanged($issue);

        if ($this->inspection->status === 'closed') {
            Flux::toast(variant: 'success', text: __('Issue resolved. The report is now closed.'));
        } else {
            Flux::toast(variant: 'success', text: __('Issue resolved.'));
        }
    }

    /**
     * Reopen one resolved issue, then set the report's status to match.
     */
    public function reopenIssue(int $issueId): void
    {
        abort_unless($this->userCanInspect(), 403);

        $issue = $this->inspection->issues()->findOrFail($issueId);

        // Someone else reopened it while this page was open.
        if ($issue->status === 'open') {
            Flux::toast(text: __('This issue was already reopened.'));

            return;
        }

        // The issue and the report's status are saved together: both or none.
        DB::transaction(function () use ($issue) {
            $issue->status = 'open';
            $issue->resolution_notes = null;
            $issue->resolved_by = null;
            $issue->resolved_at = null;
            $issue->save();

            $this->saveReportStatus();
        });

        $this->notifyStatusChanged($issue);

        Flux::toast(variant: 'success', text: __('Issue reopened. The report is open.'));
    }

    /**
     * Set the report to closed when no open issues are left, otherwise to open.
     */
    private function saveReportStatus(): void
    {
        $openIssueCount = $this->inspection->issues()->where('status', 'open')->count();

        if ($openIssueCount === 0) {
            $this->inspection->status = 'closed';
            $this->inspection->closed_at = now();
        } else {
            $this->inspection->status = 'open';
            $this->inspection->closed_at = null;
        }

        // Always a new updated_at, so the report's row flashes in the Inspections list.
        $this->inspection->updated_at = now();
        $this->inspection->save();
    }

    /**
     * Tell the bell of the facility's active managers with inspect access and of every
     * active regional director. The person who changed the issue is left out.
     */
    private function notifyStatusChanged(Issue $issue): void
    {
        $user = Auth::user();

        $managers = $this->inspection->location->users()
            ->where('users.role', UserRole::FacilityManager)
            ->where('users.is_active', true)
            ->where('users.id', '!=', $user->id)
            ->wherePivot('can_inspect', true)
            ->get();

        $directors = User::where('role', UserRole::RegionalDirector)
            ->where('is_active', true)
            ->where('id', '!=', $user->id)
            ->get();

        $recipients = $managers->concat($directors);

        Notification::send($recipients, new IssueStatusChanged($issue, $user));
    }

    /**
     * Can the signed-in user resolve and reopen the issues of this report?
     *
     * Admins and regional directors can at every facility.
     * A facility manager needs inspect access to this one.
     */
    private function userCanInspect(): bool
    {
        $user = Auth::user();

        if ($user->role === UserRole::Admin || $user->role === UserRole::RegionalDirector) {
            return true;
        }

        $access = $user->locations()->where('locations.id', $this->inspection->location_id)->first();

        if ($access === null) {
            return false;
        }

        return $access->pivot->can_inspect;
    }

    public function render(): View
    {
        // Everything the page shows, loaded in one go.
        $this->inspection->load(['location', 'user', 'issues.question', 'issues.resolver', 'questions.subQuestions']);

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
            'canInspect' => $this->userCanInspect(),
            'answerLabels' => $answerLabels,
            'answerColors' => $answerColors,
        ]);
    }
}
