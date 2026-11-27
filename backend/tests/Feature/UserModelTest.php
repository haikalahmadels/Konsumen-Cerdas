<?php

use App\Http\Resources\UserResource;
use App\Models\User;
use Database\Seeders\AdminSeeder;

it('does not allow role to be mass assigned', function () {
    $user = User::create([
        'name' => 'Rina', 'email' => 'rina@mail.test', 'password' => 'rahasia123', 'role' => 'admin',
    ]);
    expect($user->fresh()->role)->toBe('user');
});

it('has an admin factory state', function () {
    expect(User::factory()->admin()->create()->isAdmin())->toBeTrue();
    expect(User::factory()->create()->isAdmin())->toBeFalse();
});

it('exposes exactly the public user fields', function () {
    $user = User::factory()->create(['research_consent' => true]);
    $data = (new UserResource($user))->resolve();
    expect(array_keys($data))->toEqual(['id', 'name', 'email', 'role', 'research_consent', 'created_at']);
    expect($data['research_consent'])->toBeTrue();
    expect($data['created_at'])->toMatch('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}$/');
});

it('seeds the two local accounts idempotently', function () {
    $this->seed(AdminSeeder::class);
    $this->seed(AdminSeeder::class);
    expect(User::count())->toBe(2);
    expect(User::where('email', 'admin@konsumencerdas.test')->first()->isAdmin())->toBeTrue();
    expect(User::where('email', 'user@konsumencerdas.test')->first()->role)->toBe('user');
});
