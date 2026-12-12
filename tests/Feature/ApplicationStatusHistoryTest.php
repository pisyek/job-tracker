<?php

use App\Enums\ApplicationStatus;
use App\Exceptions\InvalidStatusTransition;
use App\Models\JobApplication;
use App\Models\User;
use App\Services\JobApplicationService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('records a history row when the status changes', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create();

    // Seed the initial row create() would have recorded, so the update adds to an existing row.
    $application->statusChanges()->create([
        'from_status' => null,
        'to_status' => ApplicationStatus::Wishlist,
    ]);

    app(JobApplicationService::class)->update($application, [
        'role_title' => 'Senior Backend Engineer',
        'status' => ApplicationStatus::Applied->value,
    ]);

    expect($application->statusChanges()->count())->toBe(2);

    $this->assertDatabaseHas('application_status_changes', [
        'job_application_id' => $application->id,
        'from_status' => ApplicationStatus::Wishlist->value,
        'to_status' => ApplicationStatus::Applied->value,
    ]);
});

it('does not throw or record history when the status is unchanged', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create();

    expect($application->status)->toBe(ApplicationStatus::Wishlist);

    app(JobApplicationService::class)->update($application, [
        'role_title' => 'Renamed Role',
        'status' => ApplicationStatus::Wishlist->value,
    ]);

    expect($application->status)->toBe(ApplicationStatus::Wishlist);
    expect($application->role_title)->toBe('Renamed Role');
    expect($application->statusChanges()->count())->toBe(0);
});

it('throws and records no history for an invalid backward transition', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create([
        'status' => ApplicationStatus::Applied,
    ]);

    $service = app(JobApplicationService::class);

    expect(fn () => $service->update($application, [
        'role_title' => 'Should not persist',
        'status' => ApplicationStatus::Wishlist->value,
    ]))->toThrow(InvalidStatusTransition::class);

    expect($application->status)->toBe(ApplicationStatus::Applied);
    expect($application->statusChanges()->count())->toBe(0);
});

it('throws when trying to move out of Rejected', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create([
        'status' => ApplicationStatus::Rejected,
    ]);

    $service = app(JobApplicationService::class);

    expect(fn () => $service->update($application, [
        'status' => ApplicationStatus::Applied->value,
    ]))->toThrow(InvalidStatusTransition::class);

    expect($application->status)->toBe(ApplicationStatus::Rejected);
    expect($application->statusChanges()->count())->toBe(0);
});

it('accumulates history rows in newest-first order across consecutive updates', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create();
    $service = app(JobApplicationService::class);

    $service->update($application, ['status' => ApplicationStatus::Applied->value]);
    $service->update($application, ['status' => ApplicationStatus::Interviewing->value]);

    $changes = $application->statusChanges()->get();

    expect($changes)->toHaveCount(2);
    expect($changes->first()->from_status)->toBe(ApplicationStatus::Applied);
    expect($changes->first()->to_status)->toBe(ApplicationStatus::Interviewing);
    expect($changes->last()->from_status)->toBe(ApplicationStatus::Wishlist);
    expect($changes->last()->to_status)->toBe(ApplicationStatus::Applied);
    expect($application->status)->toBe(ApplicationStatus::Interviewing);
});
