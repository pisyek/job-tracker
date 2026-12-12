<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('rejects a token request missing required fields', function () {
    $this->postJson(route('api.v1.tokens.store'), [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'password', 'device_name']);
});

it('rejects a token request with a malformed email', function () {
    $this->postJson(route('api.v1.tokens.store'), [
        'email' => 'not-an-email',
        'password' => 'password',
        'device_name' => 'vscode-local',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

it('rejects a token request with an over-long device name', function () {
    $user = User::factory()->create();

    $this->postJson(route('api.v1.tokens.store'), [
        'email' => $user->email,
        'password' => 'password',
        'device_name' => str_repeat('a', 256),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('device_name');
});

it('rejects credentials for an unknown email', function () {
    $this->postJson(route('api.v1.tokens.store'), [
        'email' => 'nobody@example.com',
        'password' => 'password',
        'device_name' => 'vscode-local',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('errors.email.0', 'These credentials do not match our records.');
});

it('rejects a wrong password', function () {
    $user = User::factory()->create();

    $this->postJson(route('api.v1.tokens.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
        'device_name' => 'vscode-local',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('errors.email.0', 'These credentials do not match our records.');
});

it('issues an api token for valid credentials', function () {
    $user = User::factory()->create();

    $this->postJson(route('api.v1.tokens.store'), [
        'email' => $user->email,
        'password' => 'password',
        'device_name' => 'vscode-local',
    ])
        ->assertCreated()
        ->assertJsonStructure(['token']);

    $this->assertDatabaseHas('personal_access_tokens', [
        'name' => 'vscode-local',
        'tokenable_id' => $user->id,
        'tokenable_type' => User::class,
    ]);
});

it('rejects unauthenticated token revocation', function () {
    $this->deleteJson(route('api.v1.tokens.destroy'))->assertUnauthorized();
});

it('revokes only the token used to make the request', function () {
    $user = User::factory()->create();
    $current = $user->createToken('laptop');
    $other = $user->createToken('phone');

    $this->withToken($current->plainTextToken)
        ->deleteJson(route('api.v1.tokens.destroy'))
        ->assertNoContent();

    $this->assertDatabaseMissing('personal_access_tokens', ['id' => $current->accessToken->id]);
    $this->assertDatabaseHas('personal_access_tokens', ['id' => $other->accessToken->id]);
});

it('leaves stored tokens intact when authenticated without a bearer token', function () {
    $user = User::factory()->create();
    $user->createToken('laptop');

    $this->actingAs($user, 'sanctum')
        ->deleteJson(route('api.v1.tokens.destroy'))
        ->assertNoContent();

    $this->assertDatabaseHas('personal_access_tokens', [
        'name' => 'laptop',
        'tokenable_id' => $user->id,
    ]);
});

it('throttles api requests to sixty per minute', function () {
    $payload = [
        'email' => 'nobody@example.com',
        'password' => 'password',
        'device_name' => 'vscode-local',
    ];

    for ($attempt = 1; $attempt <= 60; $attempt++) {
        $this->postJson(route('api.v1.tokens.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    $this->postJson(route('api.v1.tokens.store'), $payload)->assertStatus(429);
});
