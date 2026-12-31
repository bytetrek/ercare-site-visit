<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\PulseController;
use App\Http\Middleware\EnsureUserIsActive;
use App\Livewire\Admin\ChecklistManagement;
use App\Livewire\Admin\LocationManagement;
use App\Livewire\Admin\LocationPermissions;
use App\Livewire\Admin\UserManagement;
use App\Livewire\Dashboard\MainDashboard;
use App\Livewire\Inspections\InspectionForm;
use App\Livewire\Inspections\InspectionList;
use App\Livewire\Inspections\InspectionReview;
use App\Livewire\Inspections\StartInspection;
use App\Livewire\Issues\IssueTracker;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// Only for guests (not logged in). Logged-in users are sent to the dashboard.
Route::middleware('guest')->group(function () {
    Route::view('/', 'livewire.auth.login')->name('home');

    // Google sign-in
    Route::get('auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('dashboard', MainDashboard::class)->name('dashboard')->defer();

    // The issues across all reports.
    Route::livewire('issues', IssueTracker::class)->name('issues.index')->defer();

    // The list of submitted reports.
    Route::livewire('inspections', InspectionList::class)->name('inspections.index')->defer();

    // "new" comes before the {inspection} routes so it is not read as an inspection id.
    Route::livewire('inspections/new', StartInspection::class)->name('inspections.create')->defer();

    // No defer() on these two: they check access in mount(), and a 403 or a
    // redirect has to happen on the first request, before any page is shown.
    Route::livewire('inspections/{inspection}/edit', InspectionForm::class)->name('inspections.edit');
    Route::livewire('inspections/{inspection}', InspectionReview::class)->name('inspections.show');
});

// Live updates: every signed-in page asks this every 10 seconds whether anything changed.
// It runs without the session, cookies and CSRF check, so asking never keeps a session alive.
// The signed URL says who is asking (NotificationBell makes it).
Route::get('pulse', PulseController::class)
    ->withoutMiddleware([
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
        EnsureUserIsActive::class,
    ])
    ->middleware(['signed:relative', 'cache.headers:no_store'])
    ->name('pulse');

// Administration pages, for admins only.
Route::middleware(['auth', 'verified', 'can:manage-users'])->prefix('admin')->name('admin.')->group(function () {
    // defer(): the page opens at once with its skeleton (the component's
    // placeholder() view), then loads the data right after.
    Route::livewire('users', UserManagement::class)->name('users')->defer();
    Route::livewire('facilities', LocationManagement::class)->name('facilities')->defer();
    Route::livewire('facility-access', LocationPermissions::class)->name('access')->defer();
    Route::livewire('checklist', ChecklistManagement::class)->name('checklist')->defer();
});

require __DIR__.'/settings.php';
