<?php

use App\Enums\ApplicationStatus;
use App\Models\JobApplication;
use App\Models\User;
use App\Notifications\ApplicationMoved;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders the statuses, company, note, and a link to the application', function () {
    $user = User::factory()->create(['name' => 'Aisyah']);
    $application = JobApplication::factory()->forUser($user)->create([
        'role_title' => 'Backend Engineer',
    ]);
    $application->company->update(['name' => 'Acme Sdn Bhd']);

    $change = $application->statusChanges()->create([
        'from_status' => ApplicationStatus::Wishlist,
        'to_status' => ApplicationStatus::Applied,
        'note' => 'They called to schedule a screen.',
    ]);

    $mail = (new ApplicationMoved($change))->toMail($user);

    expect($mail->subject)->toBe('Backend Engineer moved to Applied')
        ->and($mail->greeting)->toBe('Hello Aisyah,')
        ->and($mail->introLines)->toBe([
            'Your application for Backend Engineer at Acme Sdn Bhd moved from Wishlist to Applied.',
            'Your note: They called to schedule a screen.',
        ])
        ->and($mail->actionText)->toBe('View the application')
        ->and($mail->actionUrl)->toBe(route('applications.show', $application));
});

it('omits the note line when the change has no note', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create(['role_title' => 'Designer']);

    $change = $application->statusChanges()->create([
        'from_status' => ApplicationStatus::Wishlist,
        'to_status' => ApplicationStatus::Interviewing,
    ]);

    $mail = (new ApplicationMoved($change))->toMail($user);

    expect($mail->introLines)->toHaveCount(1);
});

it('leaves the origin blank when the change starts the history', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create(['role_title' => 'Designer']);
    $companyName = $application->company->name;

    $change = $application->statusChanges()->create([
        'from_status' => null,
        'to_status' => ApplicationStatus::Wishlist,
    ]);

    $mail = (new ApplicationMoved($change))->toMail($user);

    expect($mail->introLines)->toBe([
        "Your application for Designer at {$companyName} moved from  to Wishlist.",
    ]);
});

it('is delivered by mail', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create();
    $change = $application->statusChanges()->create([
        'from_status' => ApplicationStatus::Wishlist,
        'to_status' => ApplicationStatus::Applied,
    ]);

    expect((new ApplicationMoved($change))->via($user))->toBe(['mail']);
});

it('has no array representation', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create();
    $change = $application->statusChanges()->create([
        'from_status' => ApplicationStatus::Wishlist,
        'to_status' => ApplicationStatus::Applied,
    ]);

    expect((new ApplicationMoved($change))->toArray($user))->toBe([]);
});
