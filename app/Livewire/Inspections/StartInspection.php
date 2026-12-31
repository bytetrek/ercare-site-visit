<?php

namespace App\Livewire\Inspections;

use App\Enums\UserRole;
use App\Models\ChecklistQuestion;
use App\Models\Inspection;
use App\Models\InspectionQuestion;
use App\Models\Location;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The first step of an inspection: choose the facility and the visit date.
 */
#[Title('New inspection')]
class StartInspection extends Component
{
    public string $locationId = '';

    public string $inspectionDate = '';

    public function mount(): void
    {
        $this->inspectionDate = today()->toDateString();
    }

    /**
     * Start the inspection, or open the draft the user already has for this facility.
     */
    public function begin(): void
    {
        $this->validate([
            'locationId' => ['required', 'integer'],
            'inspectionDate' => ['required', 'date', 'before_or_equal:today'],
        ], [
            'locationId.required' => __('Choose a facility.'),
            'inspectionDate.before_or_equal' => __('The visit date cannot be in the future.'),
        ]);

        $user = Auth::user();
        $location = Location::findOrFail($this->locationId);

        abort_unless($location->is_active, 403);

        // Admins and regional directors can inspect every facility.
        // A facility manager needs inspect access to this one.
        $canInspect = false;

        if ($user->role === UserRole::Admin || $user->role === UserRole::RegionalDirector) {
            $canInspect = true;
        } else {
            $access = $user->locations()->where('locations.id', $location->id)->first();

            if ($access !== null) {
                $canInspect = $access->pivot->can_inspect;
            }
        }

        abort_unless($canInspect, 403);

        $draft = Inspection::where('user_id', $user->id)
            ->where('location_id', $location->id)
            ->where('status', 'draft')
            ->first();

        if ($draft !== null) {
            Flux::toast(text: __('You already have a draft for :facility. Continue where you left off.', ['facility' => $location->name]));

            $this->redirectRoute('inspections.edit', $draft, navigate: true);

            return;
        }

        // The draft and its questions are saved together: all of them or none.
        $inspection = DB::transaction(function () use ($user, $location) {
            $inspection = new Inspection([
                'location_id' => $location->id,
                'user_id' => $user->id,
                'inspection_date' => $this->inspectionDate,
                'status' => 'draft',
            ]);

            // 'touch' => false: a draft must not refresh everyone's live lists.
            $inspection->save(['touch' => false]);

            $this->copyChecklist($inspection);

            return $inspection;
        });

        $this->redirectRoute('inspections.edit', $inspection, navigate: true);
    }

    /**
     * Copy every active checklist question, and its active sub-questions, into the inspection.
     *
     * Because the inspection has its own copy, later checklist edits never change it.
     * Retired questions are left out.
     */
    private function copyChecklist(Inspection $inspection): void
    {
        $checklistQuestions = ChecklistQuestion::with('subQuestions')
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        foreach ($checklistQuestions as $checklistQuestion) {
            $question = InspectionQuestion::create([
                'inspection_id' => $inspection->id,
                'checklist_section_id' => $checklistQuestion->checklist_section_id,
                'checklist_question_id' => $checklistQuestion->id,
                'text' => $checklistQuestion->text,
                'creates_issue' => $checklistQuestion->creates_issue,
                'sort_order' => $checklistQuestion->sort_order,
            ]);

            foreach ($checklistQuestion->subQuestions as $checklistSubQuestion) {
                if (! $checklistSubQuestion->is_active) {
                    continue;
                }

                InspectionQuestion::create([
                    'inspection_id' => $inspection->id,
                    'checklist_section_id' => $checklistSubQuestion->checklist_section_id,
                    'checklist_question_id' => $checklistSubQuestion->id,
                    'parent_id' => $question->id,
                    'text' => $checklistSubQuestion->text,
                    'creates_issue' => $checklistSubQuestion->creates_issue,
                    'sort_order' => $checklistSubQuestion->sort_order,
                ]);
            }
        }
    }

    /**
     * The skeleton shown while the page loads its data.
     */
    public function placeholder(): View
    {
        return view('livewire.inspections.start-inspection-skeleton');
    }

    public function render(): View
    {
        $user = Auth::user();

        $drafts = Inspection::with('location')
            ->where('user_id', $user->id)
            ->where('status', 'draft')
            ->latest()
            ->get();

        // The facilities to choose from: only active ones the user can inspect.
        if ($user->role === UserRole::Admin || $user->role === UserRole::RegionalDirector) {
            $facilities = Location::where('is_active', true)->orderBy('name')->get();
        } else {
            $facilities = $user->locations()
                ->where('locations.is_active', true)
                ->wherePivot('can_inspect', true)
                ->get();
        }

        return view('livewire.inspections.start-inspection', [
            'facilities' => $facilities,
            'drafts' => $drafts,
        ]);
    }
}
