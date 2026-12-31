<?php

namespace App\Livewire;

use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The bell in the sidebar: the unread count and the latest notifications.
 *
 * It sits in the layout, so it is on every signed-in page. Each render also
 * hands the browser a fresh pulse URL (see resources/js/pulse.js).
 */
class NotificationBell extends Component
{
    /**
     * The unread count at the last render, to tell when a new notification arrived.
     */
    public int $lastUnreadCount = 0;

    /**
     * The pulse says something changed: show a toast when a new notification arrived.
     * The bell then renders again with the new count.
     */
    #[On('pulse-changed')]
    public function checkForNewNotification(): void
    {
        $user = Auth::user();
        $unreadCount = $user->unreadNotifications()->count();

        if ($unreadCount <= $this->lastUnreadCount) {
            return;
        }

        // unreadNotifications() gives the newest first.
        $newest = $user->unreadNotifications()->first();

        Flux::toast(heading: __('New notification'), text: $newest->data['text']);
    }

    /**
     * Mark one notification as read and open its report.
     */
    public function openNotification(string $notificationId): void
    {
        $notification = Auth::user()->notifications()->findOrFail($notificationId);

        $notification->markAsRead();

        $this->redirectRoute('inspections.show', $notification->data['inspection_id'], navigate: true);
    }

    public function markAllAsRead(): void
    {
        Auth::user()->unreadNotifications()->update(['read_at' => now()]);
    }

    public function render(): View
    {
        $user = Auth::user();

        $unreadCount = $user->unreadNotifications()->count();
        $this->lastUnreadCount = $unreadCount;

        // The signed address the browser asks for live updates (GET /pulse).
        // It works for 15 minutes, and every render hands out a new one.
        // It is relative (no domain), so a proxy in front of the app can't break the signature.
        $pulseUrl = URL::temporarySignedRoute('pulse', now()->addMinutes(15), ['user' => $user->id], absolute: false);

        return view('livewire.notification-bell', [
            'notifications' => $user->notifications()->limit(10)->get(),
            'unreadCount' => $unreadCount,
            'pulseUrl' => $pulseUrl,
        ]);
    }
}
