<?php

namespace App\Notifications;

use App\Models\ApplicationStatusChange;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * "Your application moved to Interviewing." Not ShouldQueue on purpose: it is sent from
 * SendStageChangedNotification, which already runs on the queue.
 */
class ApplicationMoved extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public ApplicationStatusChange $change)
    {
        //
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $application = $this->change->jobApplication;
        $toStatus = $this->change->to_status->label();
        $fromStatus = $this->change->from_status?->label();
        $role = "{$application->role_title} at {$application->company->name}";

        // A row with no origin starts the history: the application was added, not moved.
        $summary = $fromStatus === null
            ? "Your application for {$role} was added as {$toStatus}."
            : "Your application for {$role} moved from {$fromStatus} to {$toStatus}.";

        $mail = (new MailMessage)
            ->subject("{$application->role_title} moved to {$toStatus}")
            ->greeting("Hello {$notifiable->name},")
            ->line($summary);

        if ($this->change->note !== null) {
            $mail->line("Your note: {$this->change->note}");
        }

        // A queued job has no request: route() builds this link from APP_URL.
        return $mail->action('View the application', route('applications.show', $application));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
