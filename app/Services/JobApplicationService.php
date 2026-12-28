<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Events\ApplicationStageChanged;
use App\Exceptions\InvalidStatusTransition;
use App\Models\JobApplication;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class JobApplicationService
{
    /**
     * Create a job application owned by the given user.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): JobApplication
    {
        return DB::transaction(function () use ($user, $data): JobApplication {
            $tags = $data['tags'] ?? null;
            unset($data['tags']);

            $application = $user->jobApplications()->create($data);

            $application->statusChanges()->create([
                'from_status' => null,
                'to_status' => $application->status,
            ]);

            $this->syncTags($application, $user, $tags);

            return $application;
        });
    }

    /**
     * Update the given job application.
     *
     * A status is only checked against the pipeline and written to the history
     * when it actually changes: an update that keeps the current status is a
     * no-op for status, so it neither throws nor records a history row.
     *
     * Tags are only synced when the validated data contains a "tags" key, so
     * submissions that omit the field leave the existing tag set untouched.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(JobApplication $application, array $data): JobApplication
    {
        return DB::transaction(function () use ($application, $data): JobApplication {
            $hasTags = array_key_exists('tags', $data);
            $tags = $data['tags'] ?? null;
            unset($data['tags']);

            $currentStatus = $application->status;
            $newStatus = ApplicationStatus::from($data['status']);
            $statusChanged = $newStatus !== $currentStatus;

            if ($statusChanged && ! $currentStatus->canMoveTo($newStatus)) {
                throw InvalidStatusTransition::between($currentStatus, $newStatus);
            }

            $application->update($data);

            if ($statusChanged) {
                $change = $application->statusChanges()->create([
                    'from_status' => $currentStatus,
                    'to_status' => $newStatus,
                ]);

                // trigger notification
                ApplicationStageChanged::dispatch($change);
            }

            if ($hasTags) {
                $this->syncTags($application, $application->user()->firstOrFail(), $tags);
            }

            return $application;
        });
    }

    /**
     * Delete the given job application.
     */
    public function delete(JobApplication $application): void
    {
        $application->delete();
    }

    /**
     * Replace the application's tags with the given comma-separated names.
     *
     * Names are normalised via Tag::namesFrom() and reused per owner, so
     * tags are unique per user. Tags no longer attached are detached but
     * never deleted.
     */
    private function syncTags(JobApplication $application, User $owner, mixed $tags): void
    {
        $tagIds = [];

        foreach (Tag::namesFrom(is_string($tags) ? $tags : null) as $name) {
            $tagIds[] = $owner->tags()->firstOrCreate(['name' => $name])->id;
        }

        $application->tags()->sync($tagIds);
    }
}
