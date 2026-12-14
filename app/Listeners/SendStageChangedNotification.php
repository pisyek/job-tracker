<?php

namespace App\Listeners;

use App\Events\ApplicationStageChanged;
use App\Notifications\ApplicationMoved;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendStageChangedNotification implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 3;

    /**
     * The seconds to wait before the second and the third attempt.
     *
     * @var array<int, int>
     */
    public $backoff = [60, 300];

    /**
     * The history row is gone (its application was deleted for good): drop the job, do not fail it.
     *
     * @var bool
     */
    public $deleteWhenMissingModels = true;

    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(ApplicationStageChanged $event): void
    {
        $change = $event->change;

        // Already sent: this is a retry, or the same job delivered twice.
        if ($change->notified_at !== null) {
            return;
        }

        // Null when the application went to the trash before this job ran: the relation skips
        // trashed rows, even though the queue restored the history row itself.
        $application = $change->jobApplication;

        if ($application === null) {
            return;
        }

        $application->user->notify(new ApplicationMoved($change));

        // If the job dies between the send and this save, the retry sends the email again:
        // at least once, not exactly once.
        $change->notified_at = now();
        $change->save();
    }

    /**
     * Every attempt failed. The ids are enough to find it; the exception's message may hold an
     * email address, so only its class is logged.
     */
    public function failed(ApplicationStageChanged $event, Throwable $exception): void
    {
        Log::error('Stage change email failed', [
            'status_change_id' => $event->change->id,
            'exception' => $exception::class,
        ]);
    }
}
