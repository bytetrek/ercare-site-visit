<?php

namespace App\Livewire\Inspections;

use App\Enums\UserRole;
use App\Models\ChecklistSection;
use App\Models\Inspection;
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
     * The Open / Resolved radio of each issue, keyed by issue id.
     *
     * @var array<int, string>
     */
    public array $issueStatuses = [];

    /**
     * The resolution notes field of each issue, keyed by issue id.
     *
     * @var array<int, string>
     */
    public array $issueNotes = [];

    /**
     * The saved status of each issue when this page last loaded it, keyed by issue id.
     * It tells when someone else resolved or reopened an issue.
     *
     * @var array<int, string>
     */
    public array $loadedIssueStatuses = [];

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

        // Fill the Open / Resolved radio and the notes field of each issue.
        foreach ($inspection->issues as $issue) {
            $this->issueStatuses[$issue->id] = $issue->status;
            $this->issueNotes[$issue->id] = (string) $issue->resolution_notes;
            $this->loadedIssueStatuses[$issue->id] = $issue->status;
        }
    }

    /**
     * The pulse says something changed. Livewire renders the report again
     * after this method. When someone else resolved or reopened an issue,
     * its radio and notes are filled again from the database, so a Save here
     * cannot undo their change. Issues nobody else changed keep what was typed.
     */
    #[On('pulse-changed')]
    public function refreshReport(): void
    {
        $issues = $this->inspection->issues()->get();

        foreach ($issues as $issue) {
            if ($issue->status === $this->loadedIssueStatuses[$issue->id]) {
                continue;
            }

            $this->issueStatuses[$issue->id] = $issue->status;
            $this->issueNotes[$issue->id] = (string) $issue->resolution_notes;
            $this->loadedIssueStatuses[$issue->id] = $issue->status;
        }
    }

    /**
     * Save one issue as open or resolved, then set the report's status to match.
     */
    public function saveIssue(int $issueId): void
    {
        $user = Auth::user();

        abort_unless($this->userCanInspect(), 403);

        $issue = $this->inspection->issues()->findOrFail($issueId);

        $this->validate([
            'issueStatuses.'.$issueId => ['required', 'in:open,resolved'],
            'issueNotes.'.$issueId => ['required_if:issueStatuses.'.$issueId.',resolved', 'max:2000'],
        ], [
            'issueNotes.'.$issueId.'.required_if' => __('Write the resolution notes before resolving the issue.'),
        ]);

        $newStatus = $this->issueStatuses[$issueId];
        $newNotes = trim($this->issueNotes[$issueId]);

        // The status did not change: only the notes of a resolved issue can be edited.
        if ($issue->status === $newStatus) {
            if ($newStatus === 'resolved') {
                $issue->resolution_notes = $newNotes;
                $issue->save();
            }

            Flux::toast(variant: 'success', text: __('Issue saved.'));

            return;
        }

        // The issue and the report's status are saved together: both or none.
        DB::transaction(function () use ($issue, $newStatus, $newNotes, $user) {
            if ($newStatus === 'resolved') {
                $issue->resolution_notes = $newNotes;
                $issue->resolved_by = $user->id;
                $issue->resolved_at = now();
            } else {
                $issue->resolution_notes = null;
                $issue->resolved_by = null;
                $issue->resolved_at = null;
            }

            $issue->status = $newStatus;
            $issue->save();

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
        });

        $this->loadedIssueStatuses[$issueId] = $newStatus;

        // A reopened issue has no notes any more.
        if ($newStatus === 'open') {
            $this->issueNotes[$issueId] = '';
        }

        // Who is told (the bell): the facility's active managers with inspect access and
        // every active regional director. The person who saved the issue is left out.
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

        if ($newStatus === 'open') {
            Flux::toast(variant: 'success', text: __('Issue reopened. The report is open.'));
        } elseif ($this->inspection->status === 'closed') {
            Flux::toast(variant: 'success', text: __('Issue resolved. The report is now closed.'));
        } else {
            Flux::toast(variant: 'success', text: __('Issue resolved.'));
        }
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
