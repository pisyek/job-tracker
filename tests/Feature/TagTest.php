<?php

use App\Models\JobApplication;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('creates a tag owned by the given user', function () {
    $user = User::factory()->create();

    $tag = Tag::factory()->for($user)->create(['name' => 'laravel']);

    $this->assertDatabaseHas('tags', [
        'id' => $tag->id,
        'user_id' => $user->id,
        'name' => 'laravel',
    ]);
});

it('creates a tag through the users tags relation', function () {
    $user = User::factory()->create();

    $tag = $user->tags()->create(['name' => 'remote']);

    expect($tag->user_id)->toBe($user->id);
});

it('belongs to its owner', function () {
    $user = User::factory()->create();
    $tag = Tag::factory()->for($user)->create();

    expect($tag->user->is($user))->toBeTrue();
});

it('lists the tags of a user', function () {
    $user = User::factory()->create();
    Tag::factory()->for($user)->count(2)->create();

    expect($user->tags()->count())->toBe(2);
});

it('allows the same tag name for different users', function () {
    $alice = User::factory()->create();
    $bob = User::factory()->create();

    Tag::factory()->for($alice)->create(['name' => 'laravel']);
    Tag::factory()->for($bob)->create(['name' => 'laravel']);

    $this->assertDatabaseCount('tags', 2);
});

it('rejects a duplicate tag name for the same user', function () {
    $user = User::factory()->create();
    Tag::factory()->for($user)->create(['name' => 'laravel']);

    expect(fn () => Tag::factory()->for($user)->create(['name' => 'laravel']))
        ->toThrow(QueryException::class);

    $this->assertDatabaseCount('tags', 1);
});

it('deletes a users tags when the user is deleted', function () {
    $user = User::factory()->create();
    $tag = Tag::factory()->for($user)->create();

    $user->delete();

    $this->assertDatabaseMissing('tags', ['id' => $tag->id]);
});

it('exposes the applications attached to a tag', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create();
    $tag = Tag::factory()->for($user)->create();
    $application->tags()->attach($tag);

    expect($tag->jobApplications()->pluck('id')->all())->toBe([$application->id]);
});

it('removes the pivot rows when the tag is deleted', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create();
    $tag = Tag::factory()->for($user)->create();
    $application->tags()->attach($tag);

    $tag->delete();

    $this->assertDatabaseMissing('job_application_tag', ['tag_id' => $tag->id]);
    expect($application->fresh())->not->toBeNull();
});

it('removes the pivot rows when the application is deleted', function () {
    $user = User::factory()->create();
    $application = JobApplication::factory()->forUser($user)->create();
    $tag = Tag::factory()->for($user)->create();
    $application->tags()->attach($tag);

    $application->delete();

    $this->assertDatabaseMissing('job_application_tag', ['job_application_id' => $application->id]);
});
