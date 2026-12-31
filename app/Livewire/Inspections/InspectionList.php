<?php

namespace App\Livewire\Inspections;

use App\Enums\UserRole;
use App\Models\Inspection;
use App\Models\Location;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The list of submitted reports (open or closed) at the facilities the user can see.
 *
 * Drafts are not listed here: they stay on the New inspection page.
 */
#[Title('Inspections')]
class InspectionList extends Component
{
    use WithPagination;

    // The filters. #[Url] keeps them in the address bar, so a filtered list can be shared or reloaded.
    #[Url]
    public string $facility = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $evaluator = '';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    /**
     * When the list was last rendered (a Unix timestamp), to find the rows that changed since then.
     */
    public int $lastRenderedAt = 0;

    /**
     * The pulse says something changed. Nothing to do here:
     * Livewire renders the list again after any method call.
     */
    #[On('pulse-changed')]
    public function refreshList(): void {}

    /**
     * A filter changed: go back to the first page.
     */
    public function updated(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('facility', 'status', 'evaluator', 'from', 'to');
        $this->resetPage();
    }

    /**
     * The skeleton shown while the page loads its data.
     */
    public function placeholder(): View
    {
        return view('livewire.inspections.inspection-list-skeleton');
    }

    public function render(): View
    {
        $user = Auth::user();

        // Admins and regional directors see every facility, also the inactive ones.
        // A facility manager sees the facilities they were given view access to.
        if ($user->role === UserRole::Admin || $user->role === UserRole::RegionalDirector) {
            $facilities = Location::orderBy('name')->get();
        } else {
            $facilities = $user->locations()->wherePivot('can_view', true)->get();
        }

        $facilityIds = $facilities->pluck('id');

        $query = Inspection::with(['location', 'user'])
            ->withCount('issues')
            ->withCount(['issues as open_issues_count' => function ($issues) {
                $issues->where('status', 'open');
            }])
            ->whereIn('location_id', $facilityIds)
            ->whereIn('status', ['open', 'closed']);

        if ($this->facility !== '') {
            $query->where('location_id', (int) $this->facility);
        }

        if ($this->status === 'open' || $this->status === 'closed') {
            $query->where('status', $this->status);
        }

        if ($this->evaluator !== '') {
            $query->where('user_id', (int) $this->evaluator);
        }

        // A date typed into the address bar by hand may be wrong: then it is ignored.
        if (Carbon::hasFormat($this->from, 'Y-m-d')) {
            $query->whereDate('inspection_date', '>=', $this->from);
        }

        if (Carbon::hasFormat($this->to, 'Y-m-d')) {
            $query->whereDate('inspection_date', '<=', $this->to);
        }

        $inspections = $query
            ->orderByDesc('inspection_date')
            ->orderByDesc('id')
            ->paginate(20);

        // The rows that changed since the last render get a short highlight (Alpine, in the view).
        $changedIds = [];

        if ($this->lastRenderedAt > 0) {
            foreach ($inspections as $inspection) {
                if ($inspection->updated_at->timestamp >= $this->lastRenderedAt) {
                    $changedIds[] = $inspection->id;
                }
            }
        }

        if ($changedIds !== []) {
            $this->dispatch('reports-changed', ids: $changedIds);
        }

        $this->lastRenderedAt = now()->timestamp;

        // The evaluator filter: everyone with a submitted report at these facilities.
        $evaluatorIds = Inspection::whereIn('location_id', $facilityIds)
            ->whereIn('status', ['open', 'closed'])
            ->distinct()
            ->pluck('user_id');

        $evaluators = User::whereIn('id', $evaluatorIds)->orderBy('name')->get();

        return view('livewire.inspections.inspection-list', [
            'inspections' => $inspections,
            'facilities' => $facilities,
            'evaluators' => $evaluators,
        ]);
    }
}
