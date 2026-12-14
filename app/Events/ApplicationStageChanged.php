<?php

namespace App\Events;

use App\Models\ApplicationStatusChange;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A recorded move through the pipeline. The listener emails the owner.
 */
class ApplicationStageChanged
{
    use Dispatchable, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(public ApplicationStatusChange $change)
    {
        //
    }
}
