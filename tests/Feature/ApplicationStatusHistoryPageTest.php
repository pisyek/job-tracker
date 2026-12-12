<?php

use App\Enums\ApplicationStatus;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows the status history on the show page', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create();

    $application->statusChanges()->create(['from_status' => null, 'to_status' => ApplicationStatus::Wishlist]);
    $application->statusChanges()->create([
        'from_status' => ApplicationStatus::Wishlist,
        'to_status' => ApplicationStatus::Applied,
        'note' => 'Called back for an interview.',
    ]);

    $this->actingAs($user)
        ->get(route('applications.show', $application))
        ->assertOk()
        ->assertSee('Status history')
        ->assertSee('Wishlist')
        ->assertSee('Applied')
        ->assertSee('Called back for an interview.');
});

it('shows the status history on the edit page', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create();

    $application->statusChanges()->create(['from_status' => null, 'to_status' => ApplicationStatus::Wishlist]);
    $application->statusChanges()->create([
        'from_status' => ApplicationStatus::Wishlist,
        'to_status' => ApplicationStatus::Applied,
    ]);

    $this->actingAs($user)
        ->get(route('applications.edit', $application))
        ->assertOk()
        ->assertSee('Status history')
        ->assertSee('Wishlist')
        ->assertSee('Applied');
});

it('renders the status history card when no changes are recorded', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create();

    $this->actingAs($user)
        ->get(route('applications.show', $application))
        ->assertOk()
        ->assertSee('No status changes recorded yet.');
});

it('cannot view the status history of an application owned by another user', function () {
    $application = JobApplication::factory()->forUser(User::factory()->create())->create();
    $application->statusChanges()->create(['from_status' => null, 'to_status' => ApplicationStatus::Wishlist]);

    $this->actingAs(User::factory()->create())
        ->get(route('applications.show', $application))
        ->assertNotFound();
});
