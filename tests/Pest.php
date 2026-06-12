<?php

use Devdojo\Profiles\Tests\Fixtures\User;
use Devdojo\Profiles\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)
    ->in('Unit');

function createUser(array $attributes = []): User
{
    return User::create(array_merge([
        'name' => 'Tony Stark',
        'email' => 'tony@example.com',
        'password' => bcrypt('current-password'),
    ], $attributes));
}

function loginAsUser(array $attributes = []): User
{
    $user = createUser($attributes);

    test()->actingAs($user);

    return $user;
}
