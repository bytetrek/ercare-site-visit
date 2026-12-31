<?php

namespace App\Livewire\Issues;

use App\Enums\UserRole;
use App\Models\Issue;
use App\Models\Location;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The issues at the facilities the user can see, across all reports.
 *
 * An issue is fixed on its report page: a click on a row opens that report.
 */
#[Title('Issues')]
class IssueTracker extends Component
{
    use WithPagination;

    // The filters. #[Url] keeps them in the address bar, so a filtered list can be shared or reloaded.
    // Status is "open", "resolved" or "all".
    #[Url]
    public string $status = 'open';

    #[Url]
    public string $facility = '';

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

    /**
     * The skeleton shown while the page loads its data.
     */
    public function placeholder(): View
    {
        return view('livewire.issues.issue-tracker-skeleton');
    }

    public function render(): View
    {
        $user = Auth::user();

        // Admins and regional directors see every facility, also the inactive ones.
        // A facility manager sees the facilities they were given view access to.
        if ($user->role === UserRole::Admin || $user->role === UserRole::RegionalDirector) {
            $facilities = Location::orderBy('name')->get();
        } else {
            $facilities = $user->locations()->wherePivot('can_view', true)->orderBy('name')->get();
        }

        $facilityIds = $facilities->pluck('id');

        $query = Issue::with(['location', 'question.section', 'resolver'])
            ->whereIn('location_id', $facilityIds);

        // Anything else than "resolved" or "all" (also a wrong value typed into the address bar) shows the open issues.
        if ($this->status === 'resolved') {
            $query->where('status', 'resolved');
        } elseif ($this->status !== 'all') {
            $query->where('status', 'open');
        }

        if ($this->facility !== '') {
            $query->where('location_id', (int) $this->facility);
        }

        $issues = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20);

        // For each open issue on this page: how many days it has been open, and whether it is overdue.
        // Overdue means open for more than 30 days, the same rule as on the dashboard.
        $overdueBefore = now()->subDays(30);
        $daysOpen = [];
        $overdueIds = [];

        foreach ($issues as $issue) {
            if ($issue->status !== 'open') {
                continue;
            }

            $daysOpen[$issue->id] = (int) $issue->created_at->diffInDays(now());

            if ($issue->created_at < $overdueBefore) {
                $overdueIds[] = $issue->id;
            }
        }

        return view('livewire.issues.issue-tracker', [
            'issues' => $issues,
            'facilities' => $facilities,
            'daysOpen' => $daysOpen,
            'overdueIds' => $overdueIds,
        ]);
    }
}
