<?php

use App\Enums\ApplicationStatus;
use App\Models\Company;
use App\Models\JobApplication;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('requires authentication to view applications', function () {
    $this->get(route('applications.index'))
        ->assertRedirect(route('login'));
});

it('shows a job application with its company', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create();

    $this->actingAs($user)
        ->get(route('applications.show', $application))
        ->assertOk()
        ->assertSee($application->role_title)
        ->assertSee($application->company->name);
});

it('stores a new job application for the acting user', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();

    $response = $this->actingAs($user)->post(route('applications.store'), [
        'company_id' => $company->id,
        'role_title' => 'Backend Engineer',
        'status' => ApplicationStatus::Applied->value,
        'applied_on' => '2026-11-01',
    ]);

    $this->assertDatabaseHas('job_applications', [
        'user_id' => $user->id,
        'company_id' => $company->id,
        'role_title' => 'Backend Engineer',
        'status' => 'applied',
    ]);

    $response->assertRedirect();
});

it('rejects an application without a company or role title', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('applications.store'), [
        'status' => ApplicationStatus::Wishlist->value,
    ])->assertSessionHasErrors(['company_id', 'role_title']);
});

it('rejects a company owned by another user', function () {
    $user = User::factory()->create();
    $foreignCompany = Company::factory()->create();

    $this->actingAs($user)->post(route('applications.store'), [
        'company_id' => $foreignCompany->id,
        'role_title' => 'Backend Engineer',
        'status' => ApplicationStatus::Wishlist->value,
    ])->assertSessionHasErrors('company_id');
});

it('updates a job application for the acting user', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create();
    $company = Company::factory()->for($user)->create();

    $this->actingAs($user)
        ->put(route('applications.update', $application), [
            'company_id' => $company->id,
            'role_title' => 'Senior Backend Engineer',
            'status' => ApplicationStatus::Interviewing->value,
            'salary_min' => 8000,
            'salary_max' => 12000,
            'applied_on' => '2026-11-15',
            'notes' => 'Second interview scheduled.',
        ])
        ->assertRedirect(route('applications.show', $application));

    $this->assertDatabaseHas('job_applications', [
        'id' => $application->id,
        'company_id' => $company->id,
        'role_title' => 'Senior Backend Engineer',
        'status' => ApplicationStatus::Interviewing->value,
        'salary_min' => 8000,
        'salary_max' => 12000,
    ]);
});

it('counts the job applications belonging to a company', function () {
    $company = Company::factory()->create();
    JobApplication::factory()->count(2)->for($company)->create();

    expect($company->jobApplications()->count())->toBe(2);
});

it('deletes a job application for the acting user', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create();

    $this->actingAs($user)
        ->delete(route('applications.destroy', $application))
        ->assertRedirect(route('applications.index'));

    $this->assertDatabaseMissing('job_applications', ['id' => $application->id]);
});

it('cannot delete a job application owned by another user', function () {
    $owner = User::factory()->create();
    $application = JobApplication::factory()->forUser($owner)->create();

    $this->actingAs(User::factory()->create())
        ->delete(route('applications.destroy', $application))
        ->assertNotFound();

    $this->assertDatabaseHas('job_applications', ['id' => $application->id]);
});

it('accepts comma separated tags when storing', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();

    $this->actingAs($user)->post(route('applications.store'), [
        'company_id' => $company->id,
        'role_title' => 'Backend Engineer',
        'status' => ApplicationStatus::Applied->value,
        'tags' => 'laravel, remote',
    ])->assertRedirect()->assertSessionHasNoErrors();
});

it('accepts null tags when storing', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();

    $this->actingAs($user)->post(route('applications.store'), [
        'company_id' => $company->id,
        'role_title' => 'Backend Engineer',
        'status' => ApplicationStatus::Applied->value,
        'tags' => null,
    ])->assertRedirect()->assertSessionHasNoErrors();
});

it('rejects tags longer than 255 characters', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();

    $this->actingAs($user)->post(route('applications.store'), [
        'company_id' => $company->id,
        'role_title' => 'Backend Engineer',
        'status' => ApplicationStatus::Applied->value,
        // Every tag is within the 30 character limit, so only the field limit fires.
        'tags' => str_repeat('laravel, ', 40),
    ])->assertSessionHasErrors('tags');
});

it('rejects a single tag longer than 30 characters', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();

    $this->actingAs($user)->post(route('applications.store'), [
        'company_id' => $company->id,
        'role_title' => 'Backend Engineer',
        'status' => ApplicationStatus::Applied->value,
        'tags' => 'laravel, '.str_repeat('a', 31),
    ])->assertSessionHasErrors('tags');
});

it('rejects tags sent as an array', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();

    $this->actingAs($user)->post(route('applications.store'), [
        'company_id' => $company->id,
        'role_title' => 'Backend Engineer',
        'status' => ApplicationStatus::Applied->value,
        'tags' => ['laravel', 'remote'],
    ])->assertSessionHasErrors('tags');
});

it('validates tags when updating an application', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create();
    $company = Company::factory()->for($user)->create();

    $this->actingAs($user)->put(route('applications.update', $application), [
        'company_id' => $company->id,
        'role_title' => 'Senior Backend Engineer',
        'status' => ApplicationStatus::Interviewing->value,
        'tags' => str_repeat('a', 31),
    ])->assertSessionHasErrors('tags');
});

it('persists normalized tags when storing', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();

    $response = $this->actingAs($user)->post(route('applications.store'), [
        'company_id' => $company->id,
        'role_title' => 'Backend Engineer',
        'status' => ApplicationStatus::Applied->value,
        'tags' => 'Laravel, remote, laravel',
    ]);

    $application = $user->jobApplications()->first();

    $response->assertRedirect()->assertSessionHasNoErrors();

    expect($application->tags->pluck('name')->all())->toBe(['laravel', 'remote']);

    $this->assertDatabaseHas('tags', ['user_id' => $user->id, 'name' => 'laravel']);
    $this->assertDatabaseHas('tags', ['user_id' => $user->id, 'name' => 'remote']);

    $this->assertDatabaseHas('job_application_tag', [
        'job_application_id' => $application->id,
        'tag_id' => Tag::where('user_id', $user->id)->where('name', 'laravel')->value('id'),
    ]);
});

it('replaces tags when updating with a tags value', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create();
    $company = Company::factory()->for($user)->create();

    $phpTag = Tag::factory()->for($user)->create(['name' => 'php']);

    $application->tags()->attach($phpTag);

    $this->actingAs($user)
        ->put(route('applications.update', $application), [
            'company_id' => $company->id,
            'role_title' => 'Senior Backend Engineer',
            'status' => ApplicationStatus::Interviewing->value,
            'salary_min' => 8000,
            'salary_max' => 12000,
            'applied_on' => '2026-11-15',
            'notes' => 'Second interview scheduled.',
            'tags' => 'remote, golang',
        ])
        ->assertRedirect(route('applications.show', $application));

    expect($application->tags()->pluck('name')->all())->toBe(['golang', 'remote']);

    expect($application->tags()->pluck('name'))->not->toContain('php');

    $this->assertDatabaseMissing('job_application_tag', [
        'job_application_id' => $application->id,
        'tag_id' => $phpTag->id,
    ]);
});

it('leaves tags untouched when the update omits tags', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create();
    $company = Company::factory()->for($user)->create();

    $phpTag = Tag::factory()->for($user)->create(['name' => 'php']);

    $application->tags()->attach($phpTag);

    $this->actingAs($user)
        ->put(route('applications.update', $application), [
            'company_id' => $company->id,
            'role_title' => 'Senior Backend Engineer',
            'status' => ApplicationStatus::Interviewing->value,
            'salary_min' => 8000,
            'salary_max' => 12000,
            'applied_on' => '2026-11-15',
            'notes' => 'Second interview scheduled.',
        ])
        ->assertRedirect(route('applications.show', $application));

    expect($application->tags()->pluck('name')->all())->toBe(['php']);
});

it('clears tags when updating with an empty tags string', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create();
    $company = Company::factory()->for($user)->create();

    $phpTag = Tag::factory()->for($user)->create(['name' => 'php']);

    $application->tags()->attach($phpTag);

    $this->actingAs($user)
        ->put(route('applications.update', $application), [
            'company_id' => $company->id,
            'role_title' => 'Senior Backend Engineer',
            'status' => ApplicationStatus::Interviewing->value,
            'salary_min' => 8000,
            'salary_max' => 12000,
            'applied_on' => '2026-11-15',
            'notes' => 'Second interview scheduled.',
            'tags' => '',
        ])
        ->assertRedirect(route('applications.show', $application));

    expect($application->tags()->pluck('name')->all())->toBe([]);

    $this->assertDatabaseMissing('job_application_tag', [
        'job_application_id' => $application->id,
        'tag_id' => $phpTag->id,
    ]);

    $this->assertDatabaseHas('tags', ['id' => $phpTag->id]);
});

it('orders an applications tags alphabetically with pivot timestamps', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create();

    $tags = collect(['remote', 'laravel', 'php'])
        ->map(fn (string $name) => Tag::factory()->for($user)->create(['name' => $name]));

    $application->tags()->attach($tags->pluck('id'));

    expect($application->tags()->pluck('name')->all())
        ->toBe(['laravel', 'php', 'remote']);

    $this->assertDatabaseHas('job_application_tag', [
        'job_application_id' => $application->id,
        'tag_id' => $tags->first()->id,
    ]);

    expect($application->tags()->first()->pivot->created_at)->not->toBeNull();
});

it('renders the create form', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('applications.create'))
        ->assertOk();
});

it('prefills the tags field when editing an application', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create();

    $tags = collect(['golang', 'kubernetes'])
        ->map(fn (string $name) => Tag::factory()->for($user)->create(['name' => $name]));

    $application->tags()->attach($tags->pluck('id'));

    $this->actingAs($user)
        ->get(route('applications.edit', $application))
        ->assertOk()
        ->assertSee('golang, kubernetes');
});

it('displays the application tags on the show page', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create();

    $tags = collect(['golang', 'kubernetes'])
        ->map(fn (string $name) => Tag::factory()->for($user)->create(['name' => $name]));

    $application->tags()->attach($tags->pluck('id'));

    $this->actingAs($user)
        ->get(route('applications.show', $application))
        ->assertOk()
        ->assertSee('golang')
        ->assertSee('kubernetes');
});
