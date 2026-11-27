<?php

use App\Models\User;
use Illuminate\Support\Carbon;

function registerBody(array $overrides = []): array
{
    return array_merge([
        'name' => 'Rina Lestari',
        'email' => 'rina@mail.test',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
        'research_consent' => true,
    ], $overrides);
}

it('registers a user and returns a 7-day bearer token', function () {
    Carbon::setTestNow('2026-11-27 10:15:00');
    $res = $this->postJson('/api/v1/auth/register', registerBody())->assertCreated();

    expect($res->json('data.user.role'))->toBe('user');
    expect($res->json('data.user.email'))->toBe('rina@mail.test');
    expect($res->json('data.token_type'))->toBe('Bearer');
    expect($res->json('data.expires_at'))->toBe('2026-12-04T10:15:00+07:00');
    expect($res->json('data.token'))->toBeString()->not->toBeEmpty();
    expect(User::first()->tokens()->count())->toBe(1);
    expect(User::first()->consent_at)->not->toBeNull();
});

it('normalizes email and rejects duplicates in any casing', function () {
    $this->postJson('/api/v1/auth/register', registerBody(['email' => '  Rina@Mail.TEST ']))->assertCreated();
    expect(User::first()->email)->toBe('rina@mail.test');

    $this->postJson('/api/v1/auth/register', registerBody(['email' => 'RINA@mail.test']))
        ->assertUnprocessable()
        ->assertJsonPath('errors.email.0', 'Email ini sudah terdaftar.');
});

it('ignores a role sent by the client', function () {
    $this->postJson('/api/v1/auth/register', registerBody(['role' => 'admin']))->assertCreated();
    expect(User::first()->role)->toBe('user');
});

it('requires research consent', function () {
    $this->postJson('/api/v1/auth/register', registerBody(['research_consent' => false]))
        ->assertUnprocessable()
        ->assertJsonPath('errors.research_consent.0', 'Persetujuan penelitian wajib dicentang.');
});

it('returns Indonesian validation messages', function () {
    $this->postJson('/api/v1/auth/register', ['password' => 'short', 'password_confirmation' => 'other'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.name.0', 'Nama wajib diisi.')
        ->assertJsonPath('errors.email.0', 'Email wajib diisi.')
        ->assertJsonPath('errors.password.0', 'Password minimal 8 karakter.');
});

it('rate limits registration to 10 per minute per IP', function () {
    foreach (range(1, 10) as $i) {
        $this->postJson('/api/v1/auth/register', registerBody(['email' => "u{$i}@mail.test"]))->assertCreated();
    }
    $this->postJson('/api/v1/auth/register', registerBody(['email' => 'u11@mail.test']))
        ->assertStatus(429)
        ->assertJsonPath('code', 'TOO_MANY_REQUESTS');
});
