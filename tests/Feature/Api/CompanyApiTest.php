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
