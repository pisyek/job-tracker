<?php

namespace App\Services;

use App\Models\JobApplication;
use App\Models\User;

class JobApplicationService
{
    /**
     * Create a job application owned by the given user.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): JobApplication
    {
        return $user->jobApplications()->create($data);
    }

    /**
     * Update the given job application.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(JobApplication $application, array $data): JobApplication
    {
        $application->update($data);

        return $application;
    }

    /**
     * Delete the given job application.
     */
    public function delete(JobApplication $application): void
    {
        $application->delete();
    }
}
