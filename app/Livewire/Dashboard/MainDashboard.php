<?php

namespace App\Livewire\Dashboard;

use App\Enums\UserRole;
use App\Models\Inspection;
use App\Models\Issue;
use App\Models\Location;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The first page after sign-in: four numbers, the facilities due for
 * an inspection and the open issues per facility.
 */
#[Title('Dashboard')]
class MainDashboard extends Component
{
    /**
     * The pulse says something changed. Nothing to do here:
     * Livewire renders the dashboard again after any method call.
     */
    #[On('pulse-changed')]
    public function refreshDashboard(): void {}

    /**
     * The skeleton shown while the page loads its data.
     */
    public function placeholder(): View
    {
        return view('livewire.dashboard.main-dashboard-skeleton');
    }

    public function render(): View
    {
        $user = Auth::user();

        $seesAllFacilities = false;

        if ($user->role === UserRole::Admin || $user->role === UserRole::RegionalDirector) {
            $seesAllFacilities = true;
        }

        // Admins and regional directors see every facility.
        // A facility manager sees the facilities they were given view access to.
        if ($seesAllFacilities) {
            $facilityQuery = Location::query();
        } else {
            $facilityQuery = $user->locations()->wherePivot('can_view', true);
        }

        // One query loads the facilities, each with its number of open issues
        // and the date of its last submitted visit.
        $facilities = $facilityQuery
            ->withCount(['issues as open_issues_count' => function ($issues) {
                $issues->where('status', 'open');
            }])
            ->withMax(['inspections as last_visit_date' => function ($inspections) {
                $inspections->whereIn('status', ['open', 'closed']);
            }], 'inspection_date')
            ->orderBy('name')
            ->get();

        $facilityIds = $facilities->pluck('id');

        // The four number cards.
        $monthStart = today()->startOfMonth()->toDateString();
        $monthEnd = today()->endOfMonth()->toDateString();

        $inspectionsThisMonth = Inspection::whereIn('location_id', $facilityIds)
            ->whereIn('status', ['open', 'closed'])
            ->whereDate('inspection_date', '>=', $monthStart)
            ->whereDate('inspection_date', '<=', $monthEnd)
            ->count();

        $openReportCount = Inspection::whereIn('location_id', $facilityIds)
            ->where('status', 'open')
            ->count();

        $openIssueCount = Issue::whereIn('location_id', $facilityIds)
            ->where('status', 'open')
            ->count();

        // Overdue: still open more than 30 days after it was found.
        $overdueIssueCount = Issue::whereIn('location_id', $facilityIds)
            ->where('status', 'open')
            ->where('created_at', '<', now()->subDays(30))
            ->count();

        // "Due for inspection": active facilities with no submitted visit in the last 30 days.
        $dueFacilities = [];

        foreach ($facilities as $facility) {
            if (! $facility->is_active) {
                continue;
            }

            if ($facility->last_visit_date === null) {
                $dueFacilities[] = [
                    'id' => $facility->id,
                    'name' => $facility->name,
                    'lastVisitText' => __('Never inspected'),
                ];

                continue;
            }

            $daysSinceVisit = (int) Carbon::parse($facility->last_visit_date)->diffInDays(today());

            if ($daysSinceVisit > 30) {
                $dueFacilities[] = [
                    'id' => $facility->id,
                    'name' => $facility->name,
                    'lastVisitText' => __('Last visit :days days ago', ['days' => $daysSinceVisit]),
                ];
            }
        }

        // "Open issues by facility": one bar per facility that has open issues, the biggest first.
        // The longest bar is 100% wide, the others are sized against it.
        $biggestCount = $facilities->max('open_issues_count');
        $issueBars = [];

        foreach ($facilities->sortByDesc('open_issues_count') as $facility) {
            if ($facility->open_issues_count === 0) {
                continue;
            }

            $issueBars[] = [
                'id' => $facility->id,
                'name' => $facility->name,
                'count' => $facility->open_issues_count,
                'width' => (int) round($facility->open_issues_count / $biggestCount * 100),
            ];
        }

        // The "New inspection" button is for users who can inspect at least one facility.
        if ($seesAllFacilities) {
            $canStartInspection = true;
        } else {
            $canStartInspection = $user->locations()
                ->wherePivot('can_inspect', true)
                ->where('is_active', true)
                ->exists();
        }

        return view('livewire.dashboard.main-dashboard', [
            'inspectionsThisMonth' => $inspectionsThisMonth,
            'openReportCount' => $openReportCount,
            'openIssueCount' => $openIssueCount,
            'overdueIssueCount' => $overdueIssueCount,
            'monthStart' => $monthStart,
            'monthEnd' => $monthEnd,
            'dueFacilities' => $dueFacilities,
            'issueBars' => $issueBars,
            'canStartInspection' => $canStartInspection,
        ]);
    }
}
