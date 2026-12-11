<?php

use App\Models\Tag;

it('splits comma separated input into clean tag names', function (?string $input, array $expected) {
    expect(Tag::namesFrom($input))->toBe($expected);
})->with([
    'single name' => ['laravel', ['laravel']],
    'two names' => ['laravel, remote', ['laravel', 'remote']],
    'trims whitespace around names' => ['  laravel ,remote  ', ['laravel', 'remote']],
    'lowercases names' => ['Laravel, REMOTE', ['laravel', 'remote']],
    'lowercases multibyte names' => ['TÜRKÇE, Español', ['türkçe', 'español']],
    'filters empty segments' => ['laravel,,remote,', ['laravel', 'remote']],
    'only separators' => [',,,', []],
    'empty string' => ['', []],
    'null' => [null, []],
    'removes duplicates and keeps first occurrence order' => ['remote, laravel, remote', ['remote', 'laravel']],
    'mixed noise cleans to ordered unique names' => ['Laravel, laravel,  REMOTE ,laravel', ['laravel', 'remote']],
]);
