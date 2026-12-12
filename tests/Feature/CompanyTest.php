<?php

use App\Models\Company;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows the authenticated user their own companies', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();

    $this->actingAs($user)
        ->get(route('companies.index'))
        ->assertOk()
        ->assertSee($company->name);
});

it('renders a company page owned by the user', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();

    $this->actingAs($user)
        ->get(route('companies.show', $company))
        ->assertOk()
        ->assertSee($company->name);
});

it('creates a company owned by the authenticated user', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('companies.store'), [
            'name' => 'Graduate Guild',
            'website' => 'https://example.com',
            'location' => 'Penang',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $company = Company::where('name', 'Graduate Guild')->sole();

    expect($company->user_id)->toBe($user->id)
        ->and($company->website)->toBe('https://example.com')
        ->and($company->location)->toBe('Penang');
});

it('updates a company', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create([
        'name' => 'Original Name',
        'website' => 'https://old.example.com',
        'location' => 'Penang',
    ]);

    $this->actingAs($user)
        ->put(route('companies.update', $company), [
            'name' => 'Updated Name',
            'website' => 'https://new.example.com',
            'location' => 'Johor Bahru',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('companies.show', $company));

    $this->assertDatabaseHas('companies', [
        'id' => $company->id,
        'name' => 'Updated Name',
        'website' => 'https://new.example.com',
        'location' => 'Johor Bahru',
    ]);
});

it('allows keeping the same company name when updating', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create(['name' => 'Keep This Name']);

    $this->actingAs($user)
        ->put(route('companies.update', $company), [
            'name' => 'Keep This Name',
            'website' => 'https://example.com',
            'location' => 'Penang',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('companies.show', $company));

    $this->assertDatabaseHas('companies', [
        'id' => $company->id,
        'name' => 'Keep This Name',
    ]);
});

it('deletes a company and its applications', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();
    JobApplication::factory()->for($company)->create();
    JobApplication::factory()->for($company)->create();

    $this->actingAs($user)
        ->delete(route('companies.destroy', $company))
        ->assertRedirect(route('companies.index'));

    $this->assertDatabaseMissing('companies', ['id' => $company->id]);
    $this->assertDatabaseMissing('job_applications', ['company_id' => $company->id]);
});

it('renders the edit company page', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();

    $this->actingAs($user)
        ->get(route('companies.edit', $company))
        ->assertOk()
        ->assertSee($company->name);
});

it('redirects guests away from the company pages', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
})->with(['companies.index', 'companies.create']);
