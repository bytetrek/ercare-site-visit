<?php

namespace App\Notifications;

use App\Models\Inspection;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a facility manager or regional director that a report was submitted.
 *
 * Sent as an email and as an in-app notification (the bell). Both are queued.
 */
class ReportSubmitted extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Inspection $inspection) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * The email.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $facts = $this->toArray($notifiable);

        return (new MailMessage)
            ->subject(__('Inspection report submitted: :facility', ['facility' => $facts['facility']]))
            ->line(__('A site visit report was submitted.'))
            ->line(__('Facility: :facility', ['facility' => $facts['facility']]))
            ->line(__('Visit date: :date', ['date' => $facts['inspection_date']]))
            ->line(__('Evaluator: :name', ['name' => $facts['evaluator']]))
            ->line(__('Status: :status', ['status' => $facts['status']]))
            ->line(__('Issues: :count', ['count' => $facts['issue_count']]))
            ->action(__('Open the report'), $facts['url']);
    }

    /**
     * The in-app notification: what is stored in the notifications table.
     *
     * @return array{inspection_id: int, facility: string, inspection_date: string, evaluator: string, status: string, issue_count: int, url: string, text: string}
     */
    public function toArray(object $notifiable): array
    {
        $inspection = $this->inspection;
        $issueCount = $inspection->issues()->count();

        $status = __('Open');

        if ($inspection->status === 'closed') {
            $status = __('Closed');
        }

        // The line shown in the bell and in the toast.
        $text = __(':name submitted a report for :facility with no issues.', [
            'name' => $inspection->user->name,
            'facility' => $inspection->location->name,
        ]);

        if ($issueCount > 0) {
            $text = trans_choice(':name submitted a report for :facility with :count issue.|:name submitted a report for :facility with :count issues.', $issueCount, [
                'name' => $inspection->user->name,
                'facility' => $inspection->location->name,
            ]);
        }

        return [
            'inspection_id' => $inspection->id,
            'facility' => $inspection->location->name,
            'inspection_date' => $inspection->inspection_date->format('M j, Y'),
            'evaluator' => $inspection->user->name,
            'status' => $status,
            'issue_count' => $issueCount,
            'url' => route('inspections.show', $inspection),
            'text' => $text,
        ];
    }
}
