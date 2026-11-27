<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware(['api', 'auth:sanctum', 'role:admin'])->get('api/v1/admin/_test', fn () => ['ok' => true]);
});

it('forbids a regular user with JSON 403', function () {
    $this->actingAs(User::factory()->create(), 'sanctum')
        ->getJson('/api/v1/admin/_test')
        ->assertForbidden()
        ->assertJsonPath('code', 'FORBIDDEN');
});

it('lets an admin through', function () {
    $this->actingAs(User::factory()->admin()->create(), 'sanctum')
        ->getJson('/api/v1/admin/_test')
        ->assertOk()
        ->assertJsonPath('ok', true);
});

it('asks guests to log in', function () {
    $this->getJson('/api/v1/admin/_test')->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
});
