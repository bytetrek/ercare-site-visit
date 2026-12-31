<?php

namespace App\Notifications;

use App\Models\Issue;
use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * Tells a facility manager or regional director that an issue was resolved or reopened.
 *
 * Only an in-app notification (the bell). No email, and it is not queued.
 */
class IssueStatusChanged extends Notification
{
    public function __construct(public Issue $issue, public User $changedBy) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * The in-app notification: what is stored in the notifications table.
     *
     * @return array{inspection_id: int, issue_id: int, url: string, text: string}
     */
    public function toArray(object $notifiable): array
    {
        $issue = $this->issue;

        $names = [
            'name' => $this->changedBy->name,
            'facility' => $issue->location->name,
            'issue' => $issue->description,
        ];

        // The line shown in the bell and in the toast.
        $text = __(':name reopened an issue at :facility: :issue', $names);

        if ($issue->status === 'resolved') {
            $text = __(':name resolved an issue at :facility: :issue', $names);
        }

        return [
            'inspection_id' => $issue->inspection_id,
            'issue_id' => $issue->id,
            'url' => route('inspections.show', $issue->inspection_id),
            'text' => $text,
        ];
    }
}
