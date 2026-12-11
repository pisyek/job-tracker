<?php

use App\Enums\ApplicationStatus;
use App\Models\Company;
use App\Models\JobApplication;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lists only the job applications of the authenticated api user', function () {
    $user = User::factory()->create();
    $ownCompany = Company::factory()->for($user)->create(['name' => 'Own Corp']);
    $ownApplication = JobApplication::factory()->forUser($user)->for($ownCompany)
        ->create(['role_title' => 'Own Role']);
    $bob = User::factory()->create();
    JobApplication::factory()->forUser($bob)->create(['role_title' => 'Bob Role']);

    $this->actingAs($user, 'sanctum')
        ->getJson(route('api.v1.applications.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.application_id', $ownApplication->id)
        ->assertJsonPath('data.0.role_title', 'Own Role')
        ->assertJsonPath('data.0.status', 'wishlist')
        ->assertJsonPath('data.0.company.company_id', $ownCompany->id)
        ->assertJsonPath('data.0.company.company_name', 'Own Corp');
});

it('stores a job application through the api', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();

    $this->actingAs($user, 'sanctum')
        ->postJson(route('api.v1.applications.store'), [
            'company_id' => $company->id,
            'role_title' => 'Junior Laravel Developer',
            'status' => 'applied',
            'salary_min' => 3000,
            'salary_max' => 4500,
            'applied_on' => '2026-12-01',
            'notes' => 'Found on the careers page.',
        ])
        ->assertCreated()
        ->assertJsonPath('data.role_title', 'Junior Laravel Developer')
        ->assertJsonPath('data.status', 'applied')
        ->assertJsonPath('data.status_label', 'Applied')
        ->assertJsonPath('data.salary_min', 3000)
        ->assertJsonPath('data.salary_max', 4500)
        ->assertJsonPath('data.applied_on', '2026-12-01')
        ->assertJsonPath('data.notes', 'Found on the careers page.')
        ->assertJsonMissingPath('data.company');

    $this->assertDatabaseHas('job_applications', [
        'role_title' => 'Junior Laravel Developer',
        'status' => 'applied',
        'company_id' => $company->id,
        'user_id' => $user->id,
    ]);
});

it('rejects another users company id when storing through the api', function () {
    $alice = User::factory()->create();
    $bob = User::factory()->create();
    $bobsCompany = Company::factory()->for($bob)->create();

    $this->actingAs($alice, 'sanctum')
        ->postJson(route('api.v1.applications.store'), [
            'company_id' => $bobsCompany->id,
            'role_title' => 'Sneaky Role',
            'status' => 'wishlist',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('company_id');

    expect(JobApplication::where('role_title', 'Sneaky Role')->exists())->toBeFalse();
});

it('shows a job application with its company through the api', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create(['name' => 'Graduate Guild']);
    $application = JobApplication::factory()->forUser($user)->for($company)->create([
        'role_title' => 'Backend Developer',
        'status' => ApplicationStatus::Interviewing,
        'applied_on' => '2026-11-20',
    ]);

    $this->actingAs($user, 'sanctum')
        ->getJson(route('api.v1.applications.show', $application))
        ->assertOk()
        ->assertJsonPath('data.application_id', $application->id)
        ->assertJsonPath('data.role_title', 'Backend Developer')
        ->assertJsonPath('data.status', 'interviewing')
        ->assertJsonPath('data.status_label', 'Interviewing')
        ->assertJsonPath('data.applied_on', '2026-11-20')
        ->assertJsonPath('data.company.company_id', $company->id)
        ->assertJsonPath('data.company.company_name', 'Graduate Guild');
});

it('updates a job application through the api', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create(['name' => 'Graduate Guild']);
    $application = JobApplication::factory()->forUser($user)->for($company)->create([
        'role_title' => 'Original Role',
        'status' => ApplicationStatus::Wishlist,
        'salary_min' => 3000,
        'salary_max' => 4000,
    ]);

    $this->actingAs($user, 'sanctum')
        ->putJson(route('api.v1.applications.update', $application), [
            'company_id' => $company->id,
            'role_title' => 'Updated Role',
            'status' => 'offer',
            'salary_min' => 5000,
            'salary_max' => 6000,
            'applied_on' => '2026-12-05',
            'notes' => 'Offer received!',
        ])
        ->assertOk()
        ->assertJsonPath('data.role_title', 'Updated Role')
        ->assertJsonPath('data.status', 'offer')
        ->assertJsonPath('data.status_label', 'Offer')
        ->assertJsonPath('data.salary_min', 5000)
        ->assertJsonPath('data.salary_max', 6000)
        ->assertJsonPath('data.applied_on', '2026-12-05')
        ->assertJsonPath('data.notes', 'Offer received!')
        ->assertJsonPath('data.company.company_name', 'Graduate Guild');

    $this->assertDatabaseHas('job_applications', [
        'id' => $application->id,
        'role_title' => 'Updated Role',
        'status' => 'offer',
    ]);
});

it('deletes a job application through the api', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create();

    $this->actingAs($user, 'sanctum')
        ->deleteJson(route('api.v1.applications.destroy', $application))
        ->assertNoContent();

    $this->assertDatabaseMissing('job_applications', ['id' => $application->id]);
});

it('returns not found for another users application through the api', function () {
    $alice = User::factory()->create();
    $bob = User::factory()->create();
    $bobsApplication = JobApplication::factory()->forUser($bob)->create();

    $this->actingAs($alice, 'sanctum')
        ->getJson(route('api.v1.applications.show', $bobsApplication))
        ->assertNotFound();

    $this->actingAs($alice, 'sanctum')
        ->putJson(route('api.v1.applications.update', $bobsApplication), [
            'company_id' => $bobsApplication->company_id,
            'role_title' => 'Hijacked',
            'status' => 'wishlist',
        ])
        ->assertNotFound();

    $this->actingAs($alice, 'sanctum')
        ->deleteJson(route('api.v1.applications.destroy', $bobsApplication))
        ->assertNotFound();

    expect($bobsApplication->fresh())->not->toBeNull();
});

it('rejects unauthenticated api requests for job applications', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create();

    $this->getJson(route('api.v1.applications.index'))->assertUnauthorized();
    $this->postJson(route('api.v1.applications.store'), [])->assertUnauthorized();
    $this->getJson(route('api.v1.applications.show', $application))->assertUnauthorized();
    $this->putJson(route('api.v1.applications.update', $application), [])->assertUnauthorized();
    $this->deleteJson(route('api.v1.applications.destroy', $application))->assertUnauthorized();
});

it('validates tags when storing through the api', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();

    $this->actingAs($user, 'sanctum')
        ->postJson(route('api.v1.applications.store'), [
            'company_id' => $company->id,
            'role_title' => 'Junior Laravel Developer',
            'status' => 'applied',
            'tags' => 'laravel, '.str_repeat('a', 31),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('tags')
        ->assertJsonPath('errors.tags.0', 'Each tag can be at most 30 characters.');
});

it('accepts comma separated tags when storing through the api', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();

    $this->actingAs($user, 'sanctum')
        ->postJson(route('api.v1.applications.store'), [
            'company_id' => $company->id,
            'role_title' => 'Junior Laravel Developer',
            'status' => 'applied',
            'tags' => 'laravel, remote',
        ])
        ->assertCreated()
        ->assertJsonPath('data.role_title', 'Junior Laravel Developer');

    $this->assertDatabaseHas('job_applications', [
        'role_title' => 'Junior Laravel Developer',
        'company_id' => $company->id,
        'user_id' => $user->id,
    ]);
});

it('persists tags when storing through the api', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();

    $applicationId = $this->actingAs($user, 'sanctum')
        ->postJson(route('api.v1.applications.store'), [
            'company_id' => $company->id,
            'role_title' => 'Junior Laravel Developer',
            'status' => 'applied',
            'tags' => 'laravel, remote',
        ])
        ->assertCreated()
        ->json('data.application_id');

    $this->assertDatabaseHas('tags', ['user_id' => $user->id, 'name' => 'laravel']);
    $this->assertDatabaseHas('tags', ['user_id' => $user->id, 'name' => 'remote']);

    $laravelTagId = Tag::where('user_id', $user->id)->where('name', 'laravel')->value('id');

    $this->assertDatabaseHas('job_application_tag', [
        'job_application_id' => $applicationId,
        'tag_id' => $laravelTagId,
    ]);
});

it('replaces tags when updating through the api', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create(['name' => 'Graduate Guild']);
    $application = JobApplication::factory()->forUser($user)->for($company)->create([
        'role_title' => 'Original Role',
        'status' => ApplicationStatus::Wishlist,
    ]);
    $phpTag = Tag::factory()->for($user)->create(['name' => 'php']);
    $application->tags()->attach($phpTag);

    $this->actingAs($user, 'sanctum')
        ->putJson(route('api.v1.applications.update', $application), [
            'company_id' => $company->id,
            'role_title' => 'Updated Role',
            'status' => 'offer',
            'salary_min' => 5000,
            'salary_max' => 6000,
            'applied_on' => '2026-12-05',
            'notes' => 'Offer received!',
            'tags' => 'golang',
        ])
        ->assertOk()
        ->assertJsonPath('data.role_title', 'Updated Role')
        ->assertJsonPath('data.status', 'offer');

    $this->assertDatabaseHas('job_applications', [
        'id' => $application->id,
        'role_title' => 'Updated Role',
        'status' => 'offer',
    ]);

    $this->assertDatabaseHas('tags', ['user_id' => $user->id, 'name' => 'golang']);

    $golangTagId = Tag::where('user_id', $user->id)->where('name', 'golang')->value('id');

    $this->assertDatabaseHas('job_application_tag', [
        'job_application_id' => $application->id,
        'tag_id' => $golangTagId,
    ]);

    $this->assertDatabaseMissing('job_application_tag', [
        'job_application_id' => $application->id,
        'tag_id' => $phpTag->id,
    ]);
});
