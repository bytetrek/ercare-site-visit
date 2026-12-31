<?php

namespace App\Livewire\Inspections;

use App\Enums\UserRole;
use App\Models\ChecklistSection;
use App\Models\Inspection;
use App\Models\InspectionQuestion;
use App\Models\Issue;
use App\Models\User;
use App\Notifications\ReportSubmitted;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The inspection form: a draft that its evaluator answers and then submits.
 *
 * Answers stay in the browser (plain wire:model) until Save draft, the
 * auto-save or Submit sends them all in one request. The counts are worked
 * out here in render(), so they refresh on every save.
 */
#[Title('Inspection')]
class InspectionForm extends Component
{
    public Inspection $inspection;

    /**
     * The answers, keyed by inspection question id. Group rows are not in here.
     *
     * @var array<int, array{answer: string|null, explanation: string}>
     */
    public array $answers = [];

    public string $additionalNotes = '';

    public function mount(Inspection $inspection): void
    {
        $this->inspection = $inspection;

        // A submitted inspection is read-only: show its report instead.
        if ($inspection->status !== 'draft') {
            $this->redirectRoute('inspections.show', $inspection);

            return;
        }

        $this->authorizeDraft();

        $questions = $inspection->questions()->with('subQuestions')->get();

        foreach ($questions as $question) {
            if ($question->subQuestions->isEmpty()) {
                $this->addAnswer($question);

                continue;
            }

            // A group has no answer of its own: its sub-questions are answered.
            foreach ($question->subQuestions as $subQuestion) {
                $this->addAnswer($subQuestion);
            }
        }

        if ($inspection->additional_notes !== null) {
            $this->additionalNotes = $inspection->additional_notes;
        }
    }

    /**
     * Save the answers so far. The inspection stays a draft.
     *
     * $quiet is true for the auto-save, which shows no toast.
     */
    public function saveDraft(bool $quiet = false): void
    {
        $this->authorizeDraft();

        $this->saveAnswers();

        if (! $quiet) {
            Flux::toast(variant: 'success', text: __('Draft saved. You can finish it later from New inspection.'));
        }
    }

    /**
     * Give every unanswered question of one section the section's normal answer
     * ("Yes", or "No" in Education), then save.
     */
    public function markUnanswered(int $sectionId): void
    {
        $this->authorizeDraft();

        $section = ChecklistSection::findOrFail($sectionId);

        $questionIds = InspectionQuestion::where('inspection_id', $this->inspection->id)
            ->where('checklist_section_id', $section->id)
            ->pluck('id');

        foreach ($questionIds as $questionId) {
            // Group rows have no answer.
            if (! isset($this->answers[$questionId])) {
                continue;
            }

            if ($this->answers[$questionId]['answer'] === null) {
                $this->answers[$questionId]['answer'] = $section->default_answer;
            }
        }

        $this->saveAnswers();
    }

    /**
     * Submit the report: create an issue for each "No" answer and open or close the report.
     */
    public function submit(): void
    {
        $this->authorizeDraft();

        $this->saveAnswers();

        // Checked here on the server too, not only in the browser.
        $unansweredCount = InspectionQuestion::where('inspection_id', $this->inspection->id)
            ->whereNull('answer')
            ->whereDoesntHave('subQuestions')
            ->count();

        if ($unansweredCount > 0) {
            Flux::toast(variant: 'danger', text: __(':count questions still need an answer.', ['count' => $unansweredCount]));

            return;
        }

        $noAnswers = InspectionQuestion::with('parent')
            ->where('inspection_id', $this->inspection->id)
            ->where('answer', 'no')
            ->where('creates_issue', true)
            ->get();

        // The issues and the new status are saved together: all of them or none.
        DB::transaction(function () use ($noAnswers) {
            foreach ($noAnswers as $question) {
                $description = $question->text;

                if ($question->parent !== null) {
                    $description = $question->parent->text.': '.$question->text;
                }

                Issue::create([
                    'inspection_id' => $this->inspection->id,
                    'inspection_question_id' => $question->id,
                    'location_id' => $this->inspection->location_id,
                    'description' => $description,
                    'status' => 'open',
                ]);
            }

            $this->inspection->submitted_at = now();

            if ($noAnswers->isEmpty()) {
                $this->inspection->status = 'closed';
                $this->inspection->closed_at = now();
            } else {
                $this->inspection->status = 'open';
            }

            $this->inspection->save();
        });

        // Who is told: the facility's active managers with inspect access and every
        // active regional director. The person who submitted the report is left out.
        $submitter = Auth::user();

        $managers = $this->inspection->location->users()
            ->where('users.role', UserRole::FacilityManager)
            ->where('users.is_active', true)
            ->where('users.id', '!=', $submitter->id)
            ->wherePivot('can_inspect', true)
            ->get();

        $directors = User::where('role', UserRole::RegionalDirector)
            ->where('is_active', true)
            ->where('id', '!=', $submitter->id)
            ->get();

        $recipients = $managers->concat($directors);

        // Email and in-app notification. They are queued, so the page does not wait for them.
        Notification::send($recipients, new ReportSubmitted($this->inspection));

        if ($noAnswers->isEmpty()) {
            Flux::toast(variant: 'success', text: __('Report submitted with no issues. It is closed.'));
        } else {
            Flux::toast(variant: 'success', text: __('Report submitted with :count open issues.', ['count' => $noAnswers->count()]));
        }

        $this->redirectRoute('inspections.show', $this->inspection, navigate: true);
    }

    /**
     * Only the draft's own evaluator may answer it, only while it is a draft,
     * and only while they can still inspect the facility.
     */
    private function authorizeDraft(): void
    {
        $user = Auth::user();

        abort_unless($this->inspection->user_id === $user->id, 403);
        abort_unless($this->inspection->status === 'draft', 403);

        // Admins and regional directors can inspect every facility.
        // A facility manager needs inspect access to this one.
        $canInspect = false;

        if ($user->role === UserRole::Admin || $user->role === UserRole::RegionalDirector) {
            $canInspect = true;
        } else {
            $access = $user->locations()->where('locations.id', $this->inspection->location_id)->first();

            if ($access !== null) {
                $canInspect = $access->pivot->can_inspect;
            }
        }

        abort_unless($canInspect, 403);
    }

    /**
     * Put one question's saved answer into $answers.
     */
    private function addAnswer(InspectionQuestion $question): void
    {
        $explanation = '';

        if ($question->explanation !== null) {
            $explanation = $question->explanation;
        }

        $this->answers[$question->id] = [
            'answer' => $question->answer,
            'explanation' => $explanation,
        ];
    }

    /**
     * Write $answers and the notes to the database.
     *
     * Eloquent's save() skips rows that did not change, so a plain loop is fine.
     */
    private function saveAnswers(): void
    {
        $this->validate([
            'answers.*.answer' => ['nullable', 'in:yes,no,na'],
            'answers.*.explanation' => ['nullable', 'string', 'max:2000'],
            'additionalNotes' => ['nullable', 'string', 'max:5000'],
        ]);

        $questions = InspectionQuestion::where('inspection_id', $this->inspection->id)->get();

        foreach ($questions as $question) {
            // Group rows have no answer.
            if (! isset($this->answers[$question->id])) {
                continue;
            }

            $answer = $this->answers[$question->id];
            $explanation = trim((string) $answer['explanation']);

            $question->answer = $answer['answer'];

            if ($explanation === '') {
                $question->explanation = null;
            } else {
                $question->explanation = $explanation;
            }

            $question->save();
        }

        $notes = trim($this->additionalNotes);

        if ($notes === '') {
            $this->inspection->additional_notes = null;
        } else {
            $this->inspection->additional_notes = $notes;
        }

        // 'touch' => false: saving a draft must not refresh everyone's live lists.
        $this->inspection->save(['touch' => false]);

        // Tells the page the answers are in the database. Only now does the
        // browser stop warning about unsaved answers.
        $this->dispatch('draft-saved');
    }

    /**
     * One question as a plain row for the page.
     *
     * @return array{id: int, number: string, text: string, label: string, isGroup: bool, isSub: bool, createsIssue: bool, noteOpensOn: string}
     */
    private function questionRow(InspectionQuestion $question, string $number, string $label, bool $isSub, string $defaultAnswer): array
    {
        // The answer that opens the explanation box by itself:
        // "Yes" in a section where "No" is the normal answer (Education),
        // "No" on a question that creates an issue, otherwise none.
        $noteOpensOn = '';

        if ($defaultAnswer === 'no') {
            $noteOpensOn = 'yes';
        } elseif ($question->creates_issue) {
            $noteOpensOn = 'no';
        }

        return [
            'id' => $question->id,
            'number' => $number,
            'text' => $question->text,
            'label' => $label,
            'isGroup' => false,
            'isSub' => $isSub,
            'createsIssue' => $question->creates_issue,
            'noteOpensOn' => $noteOpensOn,
        ];
    }

    public function render(): View
    {
        $checklistSections = ChecklistSection::orderBy('sort_order')->get();

        $questions = $this->inspection->questions()->with('subQuestions')->get();
        $questionsBySection = $questions->groupBy('checklist_section_id');

        $sections = [];
        $issuesToCreate = [];
        $totalQuestions = 0;
        $counts = ['yes' => 0, 'no' => 0, 'na' => 0, 'unanswered' => 0];

        foreach ($checklistSections as $checklistSection) {
            $sectionQuestions = $questionsBySection->get($checklistSection->id);

            // A section with no questions in this inspection is not shown.
            if ($sectionQuestions === null) {
                continue;
            }

            // The rows of the section: a group heading or a question to answer.
            $rows = [];
            $number = 0;

            foreach ($sectionQuestions as $question) {
                $number = $number + 1;

                if ($question->subQuestions->isEmpty()) {
                    $rows[] = $this->questionRow($question, (string) $number, $question->text, false, $checklistSection->default_answer);

                    continue;
                }

                $rows[] = [
                    'id' => $question->id,
                    'number' => (string) $number,
                    'text' => $question->text,
                    'label' => $question->text,
                    'isGroup' => true,
                    'isSub' => false,
                    'createsIssue' => false,
                    'noteOpensOn' => '',
                ];

                $subNumber = 0;

                foreach ($question->subQuestions as $subQuestion) {
                    $subNumber = $subNumber + 1;

                    $rows[] = $this->questionRow(
                        $subQuestion,
                        $number.'.'.$subNumber,
                        $question->text.': '.$subQuestion->text,
                        true,
                        $checklistSection->default_answer,
                    );
                }
            }

            // Count the section's answers as they are right now.
            $questionCount = 0;
            $answeredCount = 0;
            $issueCount = 0;

            foreach ($rows as $row) {
                if ($row['isGroup']) {
                    continue;
                }

                $questionCount = $questionCount + 1;
                $answer = $this->answers[$row['id']]['answer'];

                if ($answer === null) {
                    $counts['unanswered'] = $counts['unanswered'] + 1;

                    continue;
                }

                $answeredCount = $answeredCount + 1;
                $counts[$answer] = $counts[$answer] + 1;

                if ($answer === 'no' && $row['createsIssue']) {
                    $issueCount = $issueCount + 1;

                    $issuesToCreate[] = [
                        'id' => $row['id'],
                        'label' => $row['label'],
                        'sectionName' => $checklistSection->section_name,
                        'explanation' => $this->answers[$row['id']]['explanation'],
                    ];
                }
            }

            $sections[] = [
                'id' => $checklistSection->id,
                'name' => $checklistSection->section_name,
                'defaultAnswer' => $checklistSection->default_answer,
                'questionCount' => $questionCount,
                'answeredCount' => $answeredCount,
                'issueCount' => $issueCount,
                'rows' => $rows,
            ];

            $totalQuestions = $totalQuestions + $questionCount;
        }

        // The page opens on the first section that still has unanswered questions.
        $firstUnfinishedSection = 'review';

        foreach ($sections as $position => $section) {
            if ($section['answeredCount'] < $section['questionCount']) {
                $firstUnfinishedSection = $position;

                break;
            }
        }

        // The three answer buttons, with the colour each one gets when chosen.
        $answerOptions = [
            ['value' => 'yes', 'label' => __('Yes'), 'chosenClass' => 'peer-checked:bg-emerald-600 peer-checked:text-white'],
            ['value' => 'no', 'label' => __('No'), 'chosenClass' => 'peer-checked:bg-rose-600 peer-checked:text-white'],
            ['value' => 'na', 'label' => __('N/A'), 'chosenClass' => 'peer-checked:bg-ink-600 peer-checked:text-white'],
        ];

        return view('livewire.inspections.inspection-form', [
            'sections' => $sections,
            'issuesToCreate' => $issuesToCreate,
            'counts' => $counts,
            'totalQuestions' => $totalQuestions,
            'answeredCount' => $totalQuestions - $counts['unanswered'],
            'firstUnfinishedSection' => $firstUnfinishedSection,
            'answerOptions' => $answerOptions,
        ]);
    }
}
