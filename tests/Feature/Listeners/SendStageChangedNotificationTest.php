<?php

use App\Enums\ApplicationStatus;
use App\Events\ApplicationStageChanged;
use App\Listeners\SendStageChangedNotification;
use App\Models\JobApplication;
use App\Models\User;
use App\Notifications\ApplicationMoved;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

it('emails the owner and marks the change as notified', function () {
    $this->travelTo('2026-12-14 10:00:00');

    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create();
    $change = $application->statusChanges()->create([
        'from_status' => ApplicationStatus::Wishlist,
        'to_status' => ApplicationStatus::Applied,
    ]);

    Notification::fake();

    (new SendStageChangedNotification)->handle(new ApplicationStageChanged($change));

    Notification::assertSentTo(
        $user,
        ApplicationMoved::class,
        fn (ApplicationMoved $notification, array $channels): bool => $notification->change->is($change)
            && $channels === ['mail'],
    );
    Notification::assertCount(1);

    expect($change->refresh()->notified_at->toDateTimeString())->toBe('2026-12-14 10:00:00');
    $this->assertDatabaseHas('application_status_changes', [
        'id' => $change->id,
        'notified_at' => '2026-12-14 10:00:00',
    ]);
});

it('does not email again when the change is already notified', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create();
    $change = $application->statusChanges()->create([
        'from_status' => ApplicationStatus::Wishlist,
        'to_status' => ApplicationStatus::Applied,
    ]);
    $change->forceFill(['notified_at' => '2026-12-01 09:00:00'])->save();

    Notification::fake();
    $this->travelTo('2026-12-14 10:00:00');

    (new SendStageChangedNotification)->handle(new ApplicationStageChanged($change));

    Notification::assertNothingSent();

    expect($change->refresh()->notified_at->toDateTimeString())->toBe('2026-12-01 09:00:00');
});

it('does not email when the application has been deleted', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create();
    $change = $application->statusChanges()->create([
        'from_status' => ApplicationStatus::Wishlist,
        'to_status' => ApplicationStatus::Applied,
    ]);

    $application->delete();

    Notification::fake();

    (new SendStageChangedNotification)->handle(new ApplicationStageChanged($change));

    Notification::assertNothingSent();

    expect($change->notified_at)->toBeNull();
    $this->assertDatabaseMissing('application_status_changes', ['id' => $change->id]);
});

it('logs only the change id and exception class when the email fails for good', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create();
    $change = $application->statusChanges()->create([
        'from_status' => ApplicationStatus::Wishlist,
        'to_status' => ApplicationStatus::Applied,
    ]);

    Log::spy();

    (new SendStageChangedNotification)->failed(
        new ApplicationStageChanged($change),
        new RuntimeException('SMTP rejected the message for person@example.com'),
    );

    Log::shouldHaveReceived('error')->once()->with('Stage change email failed', [
        'status_change_id' => $change->id,
        'exception' => RuntimeException::class,
    ]);
});
