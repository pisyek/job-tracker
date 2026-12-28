<?php

use App\Enums\ApplicationStatus;
use App\Events\ApplicationStageChanged;
use App\Exceptions\InvalidStatusTransition;
use App\Models\JobApplication;
use App\Models\User;
use App\Notifications\ApplicationMoved;
use App\Services\JobApplicationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

it('dispatches a stage changed event carrying the recorded move', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create();

    Event::fake([ApplicationStageChanged::class]);

    app(JobApplicationService::class)->update($application, [
        'status' => ApplicationStatus::Applied->value,
    ]);

    Event::assertDispatched(
        ApplicationStageChanged::class,
        fn (ApplicationStageChanged $event): bool => $event->change->job_application_id === $application->id
            && $event->change->from_status === ApplicationStatus::Wishlist
            && $event->change->to_status === ApplicationStatus::Applied
            && $event->change->exists,
    );
});

it('does not dispatch an event when the status is unchanged', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create();

    Event::fake([ApplicationStageChanged::class]);

    app(JobApplicationService::class)->update($application, [
        'role_title' => 'Renamed Role',
        'status' => ApplicationStatus::Wishlist->value,
    ]);

    Event::assertNotDispatched(ApplicationStageChanged::class);
});

it('does not dispatch an event for a forbidden move', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create([
        'status' => ApplicationStatus::Applied,
    ]);

    Event::fake([ApplicationStageChanged::class]);

    expect(fn () => app(JobApplicationService::class)->update($application, [
        'status' => ApplicationStatus::Wishlist->value,
    ]))->toThrow(InvalidStatusTransition::class);

    Event::assertNotDispatched(ApplicationStageChanged::class);
});

it('emails the owner once when the service records a move', function () {
    $this->travelTo('2026-12-14 10:00:00');

    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create();

    Notification::fake();

    app(JobApplicationService::class)->update($application, [
        'status' => ApplicationStatus::Applied->value,
    ]);

    Notification::assertSentTo($user, ApplicationMoved::class);
    Notification::assertCount(1);

    $change = $application->statusChanges()->first();

    expect($change->notified_at->toDateTimeString())->toBe('2026-12-14 10:00:00');
});
