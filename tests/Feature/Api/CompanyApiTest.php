<?php

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lists only the companies of the authenticated api user', function () {
    $user = User::factory()->create();
    $ownCompany = Company::factory()->for($user)->create();
    Company::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->getJson(route('api.v1.companies.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.company_id', $ownCompany->id);
});

it('stores a company through the api', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->postJson(route('api.v1.companies.store'), [
            'name' => 'Graduate Guild',
            'website' => 'https://example.com',
            'location' => 'Penang',
        ])
        ->assertCreated()
        ->assertJsonPath('data.company_name', 'Graduate Guild')
        ->assertJsonPath('data.company_url', 'https://example.com')
        ->assertJsonPath('data.company_location', 'Penang');

    $this->assertDatabaseHas('companies', [
        'name' => 'Graduate Guild',
        'user_id' => $user->id,
    ]);
});

it('shows a single company through the api', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create([
        'name' => 'Graduate Guild',
        'website' => 'https://example.com',
        'location' => 'Penang',
    ]);

    $this->actingAs($user, 'sanctum')
        ->getJson(route('api.v1.companies.show', $company))
        ->assertOk()
        ->assertJsonPath('data.company_id', $company->id)
        ->assertJsonPath('data.company_name', 'Graduate Guild')
        ->assertJsonPath('data.company_url', 'https://example.com')
        ->assertJsonPath('data.company_location', 'Penang');
});

it('updates a company through the api', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create([
        'name' => 'Original Name',
        'website' => 'https://old.example.com',
        'location' => 'Penang',
    ]);

    $this->actingAs($user, 'sanctum')
        ->putJson(route('api.v1.companies.update', $company), [
            'name' => 'Updated Name',
            'website' => 'https://new.example.com',
            'location' => 'Johor Bahru',
        ])
        ->assertOk()
        ->assertJsonPath('data.company_name', 'Updated Name')
        ->assertJsonPath('data.company_url', 'https://new.example.com')
        ->assertJsonPath('data.company_location', 'Johor Bahru');

    $this->assertDatabaseHas('companies', [
        'id' => $company->id,
        'name' => 'Updated Name',
        'website' => 'https://new.example.com',
        'location' => 'Johor Bahru',
    ]);
});

it('deletes a company through the api', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();

    $this->actingAs($user, 'sanctum')
        ->deleteJson(route('api.v1.companies.destroy', $company))
        ->assertNoContent();

    $this->assertDatabaseMissing('companies', ['id' => $company->id]);
});

it('returns not found for another users company through the api', function () {
    $alice = User::factory()->create();
    $bob = User::factory()->create();
    $bobsCompany = Company::factory()->for($bob)->create();

    $this->actingAs($alice, 'sanctum')
        ->getJson(route('api.v1.companies.show', $bobsCompany))
        ->assertNotFound();

    $this->actingAs($alice, 'sanctum')
        ->putJson(route('api.v1.companies.update', $bobsCompany), ['name' => 'Hijacked'])
        ->assertNotFound();

    $this->actingAs($alice, 'sanctum')
        ->deleteJson(route('api.v1.companies.destroy', $bobsCompany))
        ->assertNotFound();

    expect($bobsCompany->fresh())->not->toBeNull();
});

it('rejects unauthenticated api requests for companies', function () {
    $user = User::factory()->create();
    $company = Company::factory()->for($user)->create();

    $this->getJson(route('api.v1.companies.index'))->assertUnauthorized();
    $this->postJson(route('api.v1.companies.store'), ['name' => 'Nope'])->assertUnauthorized();
    $this->getJson(route('api.v1.companies.show', $company))->assertUnauthorized();
    $this->putJson(route('api.v1.companies.update', $company), ['name' => 'Nope'])->assertUnauthorized();
    $this->deleteJson(route('api.v1.companies.destroy', $company))->assertUnauthorized();
});
