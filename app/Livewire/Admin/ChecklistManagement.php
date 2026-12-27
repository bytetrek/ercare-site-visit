<?php

namespace App\Livewire\Admin;

use App\Models\TemplateItem;
use App\Models\TemplateSection;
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

        $section = TemplateSection::findOrFail($sectionId);

        $text = trim($text);

        if ($text === '') {
            Flux::toast(variant: 'danger', text: __('Type the question first.'));

            return;
        }

        if (mb_strlen($text) > 255) {
            Flux::toast(variant: 'danger', text: __('The question is too long. Keep it under 255 characters.'));

            return;
        }

        $lastSortOrder = TemplateItem::where('template_section_id', $section->id)
            ->whereNull('parent_item_id')
            ->max('sort_order');

        // In a section where "No" is the normal answer (Education), questions are info only.
        $createsIssue = true;

        if ($section->default_answer === 'no') {
            $createsIssue = false;
        }

        TemplateItem::create([
            'template_section_id' => $section->id,
            'measure_text' => $text,
            'creates_issue' => $createsIssue,
            'sort_order' => $lastSortOrder + 1,
        ]);

        Flux::toast(variant: 'success', text: __('Question added to :section.', ['section' => $section->section_name]));
    }

    /**
     * Add a sub-item under a top-level question. The question then becomes a group.
     */
    public function addSubItem(int $parentId, string $text): void
    {
        Gate::authorize('manage-users');

        $parent = TemplateItem::findOrFail($parentId);

        // Sub-items are one level deep only.
        if ($parent->parent_item_id !== null) {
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

        $section = TemplateSection::findOrFail($parent->template_section_id);

        $activeSubItems = TemplateItem::where('parent_item_id', $parent->id)
            ->where('is_active', true)
            ->count();

        $lastSortOrder = TemplateItem::where('parent_item_id', $parent->id)->max('sort_order');

        $createsIssue = true;

        if ($section->default_answer === 'no') {
            $createsIssue = false;
        }

        TemplateItem::create([
            'template_section_id' => $section->id,
            'parent_item_id' => $parent->id,
            'measure_text' => $text,
            'creates_issue' => $createsIssue,
            'sort_order' => $lastSortOrder + 1,
        ]);

        if ($activeSubItems === 0) {
            Flux::toast(variant: 'success', text: __('":question" is now a group. Inspectors answer its sub-items instead.', ['question' => $parent->measure_text]));
        } else {
            Flux::toast(variant: 'success', text: __('Sub-item added.'));
        }
    }

    /**
     * Change the wording of a question.
     */
    public function rewordQuestion(int $itemId, string $text): void
    {
        Gate::authorize('manage-users');

        $item = TemplateItem::findOrFail($itemId);

        $text = trim($text);

        if ($text === '') {
            Flux::toast(variant: 'danger', text: __('Type the question first.'));

            return;
        }

        if (mb_strlen($text) > 255) {
            Flux::toast(variant: 'danger', text: __('The question is too long. Keep it under 255 characters.'));

            return;
        }

        $item->measure_text = $text;
        $item->save();

        Flux::toast(variant: 'success', text: __('Question reworded. New inspections will use the new wording.'));
    }

    /**
     * Move a question one place up or down. $direction is 'up' or 'down'.
     */
    public function moveQuestion(int $itemId, string $direction): void
    {
        Gate::authorize('manage-users');

        $item = TemplateItem::findOrFail($itemId);

        // A question only swaps places with an active question at its own level:
        // the same section and, for a sub-item, the same parent.
        $neighbours = TemplateItem::where('template_section_id', $item->template_section_id)
            ->where('is_active', true);

        if ($item->parent_item_id === null) {
            $neighbours->whereNull('parent_item_id');
        } else {
            $neighbours->where('parent_item_id', $item->parent_item_id);
        }

        if ($direction === 'up') {
            $neighbour = $neighbours->where('sort_order', '<', $item->sort_order)
                ->orderBy('sort_order', 'desc')
                ->first();
        } else {
            $neighbour = $neighbours->where('sort_order', '>', $item->sort_order)
                ->orderBy('sort_order', 'asc')
                ->first();
        }

        // Already first or last: nothing to swap with.
        if ($neighbour === null) {
            return;
        }

        $itemSortOrder = $item->sort_order;

        $item->sort_order = $neighbour->sort_order;
        $item->save();

        $neighbour->sort_order = $itemSortOrder;
        $neighbour->save();

        Flux::toast(text: __('Order saved.'));
    }

    /**
     * Switch a question between "a No answer creates an issue" and "info only".
     */
    public function toggleCreatesIssue(int $itemId): void
    {
        Gate::authorize('manage-users');

        $item = TemplateItem::findOrFail($itemId);
        $item->creates_issue = ! $item->creates_issue;
        $item->save();

        if ($item->creates_issue) {
            Flux::toast(text: __('A "No" answer will now create an issue.'));
        } else {
            Flux::toast(text: __('This question is now info only. A "No" answer won\'t create an issue.'));
        }
    }

    /**
     * Retire a question so new inspections no longer ask it.
     * Retiring a group hides its sub-items with it.
     */
    public function retireQuestion(int $itemId): void
    {
        Gate::authorize('manage-users');

        $item = TemplateItem::findOrFail($itemId);

        // A section must keep at least one question to answer. That can only go
        // wrong when the last active top-level question is retired: retiring a
        // sub-item always leaves its parent (or the other sub-items) behind.
        if ($item->parent_item_id === null) {
            $otherQuestions = TemplateItem::where('template_section_id', $item->template_section_id)
                ->whereNull('parent_item_id')
                ->where('is_active', true)
                ->where('id', '!=', $item->id)
                ->count();

            if ($otherQuestions === 0) {
                Flux::toast(variant: 'danger', text: __('A section needs at least one question.'));

                return;
            }
        }

        $item->is_active = false;
        $item->save();

        Flux::toast(text: __('":question" retired. Past reports still show it.', ['question' => $item->measure_text]));
    }

    /**
     * Bring a retired question back.
     */
    public function restoreQuestion(int $itemId): void
    {
        Gate::authorize('manage-users');

        $item = TemplateItem::findOrFail($itemId);
        $item->is_active = true;
        $item->save();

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
        $sections = TemplateSection::with('items.children')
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

            foreach ($section->items as $item) {
                if (! $item->is_active) {
                    $retired = $retired + 1;

                    continue;
                }

                $activeSubItems = 0;

                foreach ($item->children as $subItem) {
                    if ($subItem->is_active) {
                        $activeSubItems = $activeSubItems + 1;
                    } else {
                        $retired = $retired + 1;
                    }
                }

                if ($activeSubItems > 0) {
                    $questions = $questions + $activeSubItems;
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
