<?php

namespace App\Livewire\Admin;

use App\Models\ChecklistQuestion;
use App\Models\ChecklistSection;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The inspection checklist: the questions of each section.
 *
 * Questions are never deleted, only retired, because past inspections point at them.
 */
#[Title('Checklist')]
class ChecklistManagement extends Component
{
    /**
     * Add a new question at the bottom of a section.
     */
    public function addQuestion(int $sectionId, string $text): void
    {
        Gate::authorize('manage-users');

        $section = ChecklistSection::findOrFail($sectionId);

        $text = trim($text);

        if ($text === '') {
            Flux::toast(variant: 'danger', text: __('Type the question first.'));

            return;
        }

        if (mb_strlen($text) > 255) {
            Flux::toast(variant: 'danger', text: __('The question is too long. Keep it under 255 characters.'));

            return;
        }

        $lastSortOrder = ChecklistQuestion::where('checklist_section_id', $section->id)
            ->whereNull('parent_id')
            ->max('sort_order');

        // In a section where "No" is the normal answer (Education), questions are info only.
        $createsIssue = true;

        if ($section->default_answer === 'no') {
            $createsIssue = false;
        }

        ChecklistQuestion::create([
            'checklist_section_id' => $section->id,
            'text' => $text,
            'creates_issue' => $createsIssue,
            'sort_order' => $lastSortOrder + 1,
        ]);

        Flux::toast(variant: 'success', text: __('Question added to :section.', ['section' => $section->section_name]));
    }

    /**
     * Add a sub-item under a top-level question. The question then becomes a group.
     */
    public function addSubQuestion(int $parentId, string $text): void
    {
        Gate::authorize('manage-users');

        $parent = ChecklistQuestion::findOrFail($parentId);

        // Sub-items are one level deep only.
        if ($parent->parent_id !== null) {
            Flux::toast(variant: 'danger', text: __('A sub-item cannot have its own sub-items.'));

            return;
        }

        $text = trim($text);

        if ($text === '') {
            Flux::toast(variant: 'danger', text: __('Type the sub-item first.'));

            return;
        }

        if (mb_strlen($text) > 255) {
            Flux::toast(variant: 'danger', text: __('The sub-item is too long. Keep it under 255 characters.'));

            return;
        }

        $section = ChecklistSection::findOrFail($parent->checklist_section_id);

        $activeSubQuestions = ChecklistQuestion::where('parent_id', $parent->id)
            ->where('is_active', true)
            ->count();

        $lastSortOrder = ChecklistQuestion::where('parent_id', $parent->id)->max('sort_order');

        $createsIssue = true;

        if ($section->default_answer === 'no') {
            $createsIssue = false;
        }

        ChecklistQuestion::create([
            'checklist_section_id' => $section->id,
            'parent_id' => $parent->id,
            'text' => $text,
            'creates_issue' => $createsIssue,
            'sort_order' => $lastSortOrder + 1,
        ]);

        if ($activeSubQuestions === 0) {
            Flux::toast(variant: 'success', text: __('":question" is now a group. Inspectors answer its sub-items instead.', ['question' => $parent->text]));
        } else {
            Flux::toast(variant: 'success', text: __('Sub-item added.'));
        }
    }

    /**
     * Change the wording of a question.
     */
    public function rewordQuestion(int $questionId, string $text): void
    {
        Gate::authorize('manage-users');

        $question = ChecklistQuestion::findOrFail($questionId);

        $text = trim($text);

        if ($text === '') {
            Flux::toast(variant: 'danger', text: __('Type the question first.'));

            return;
        }

        if (mb_strlen($text) > 255) {
            Flux::toast(variant: 'danger', text: __('The question is too long. Keep it under 255 characters.'));

            return;
        }

        $question->text = $text;
        $question->save();

        Flux::toast(variant: 'success', text: __('Question reworded. New inspections will use the new wording.'));
    }

    /**
     * Move a question one place up or down. $direction is 'up' or 'down'.
     */
    public function moveQuestion(int $questionId, string $direction): void
    {
        Gate::authorize('manage-users');

        $question = ChecklistQuestion::findOrFail($questionId);

        // A question only swaps places with an active question at its own level:
        // the same section and, for a sub-item, the same parent.
        $neighbours = ChecklistQuestion::where('checklist_section_id', $question->checklist_section_id)
            ->where('is_active', true);

        if ($question->parent_id === null) {
            $neighbours->whereNull('parent_id');
        } else {
            $neighbours->where('parent_id', $question->parent_id);
        }

        if ($direction === 'up') {
            $neighbour = $neighbours->where('sort_order', '<', $question->sort_order)
                ->orderBy('sort_order', 'desc')
                ->first();
        } else {
            $neighbour = $neighbours->where('sort_order', '>', $question->sort_order)
                ->orderBy('sort_order', 'asc')
                ->first();
        }

        // Already first or last: nothing to swap with.
        if ($neighbour === null) {
            return;
        }

        $questionSortOrder = $question->sort_order;

        $question->sort_order = $neighbour->sort_order;
        $question->save();

        $neighbour->sort_order = $questionSortOrder;
        $neighbour->save();

        Flux::toast(text: __('Order saved.'));
    }

    /**
     * Switch a question between "a No answer creates an issue" and "info only".
     */
    public function toggleCreatesIssue(int $questionId): void
    {
        Gate::authorize('manage-users');

        $question = ChecklistQuestion::findOrFail($questionId);
        $question->creates_issue = ! $question->creates_issue;
        $question->save();

        if ($question->creates_issue) {
            Flux::toast(text: __('A "No" answer will now create an issue.'));
        } else {
            Flux::toast(text: __('This question is now info only. A "No" answer won\'t create an issue.'));
        }
    }

    /**
     * Retire a question so new inspections no longer ask it.
     * Retiring a group hides its sub-items with it.
     */
    public function retireQuestion(int $questionId): void
    {
        Gate::authorize('manage-users');

        $question = ChecklistQuestion::findOrFail($questionId);

        // A section must keep at least one question to answer. That can only go
        // wrong when the last active top-level question is retired: retiring a
        // sub-item always leaves its parent (or the other sub-items) behind.
        if ($question->parent_id === null) {
            $otherQuestions = ChecklistQuestion::where('checklist_section_id', $question->checklist_section_id)
                ->whereNull('parent_id')
                ->where('is_active', true)
                ->where('id', '!=', $question->id)
                ->count();

            if ($otherQuestions === 0) {
                Flux::toast(variant: 'danger', text: __('A section needs at least one question.'));

                return;
            }
        }

        $question->is_active = false;
        $question->save();

        Flux::toast(text: __('":question" retired. Past reports still show it.', ['question' => $question->text]));
    }

    /**
     * Bring a retired question back.
     */
    public function restoreQuestion(int $questionId): void
    {
        Gate::authorize('manage-users');

        $question = ChecklistQuestion::findOrFail($questionId);
        $question->is_active = true;
        $question->save();

        Flux::toast(variant: 'success', text: __('Question restored.'));
    }

    /**
     * The skeleton shown while the page loads its data.
     */
    public function placeholder(): View
    {
        return view('livewire.admin.checklist-skeleton');
    }

    public function render(): View
    {
        // One load for the whole page: sections, their questions and the sub-items.
        $sections = ChecklistSection::with('questions.subQuestions')
            ->orderBy('sort_order')
            ->get();

        // Count, per section, the questions an inspector answers and the retired ones.
        // A group (a question with active sub-items) is not answered itself: its sub-items are.
        $questionCounts = [];
        $retiredCounts = [];
        $totalQuestions = 0;

        foreach ($sections as $section) {
            $questions = 0;
            $retired = 0;

            foreach ($section->questions as $question) {
                if (! $question->is_active) {
                    $retired = $retired + 1;

                    continue;
                }

                $activeSubQuestions = 0;

                foreach ($question->subQuestions as $subQuestion) {
                    if ($subQuestion->is_active) {
                        $activeSubQuestions = $activeSubQuestions + 1;
                    } else {
                        $retired = $retired + 1;
                    }
                }

                if ($activeSubQuestions > 0) {
                    $questions = $questions + $activeSubQuestions;
                } else {
                    $questions = $questions + 1;
                }
            }

            $questionCounts[$section->id] = $questions;
            $retiredCounts[$section->id] = $retired;
            $totalQuestions = $totalQuestions + $questions;
        }

        return view('livewire.admin.checklist-management', [
            'sections' => $sections,
            'questionCounts' => $questionCounts,
            'retiredCounts' => $retiredCounts,
            'totalQuestions' => $totalQuestions,
        ]);
    }
}
