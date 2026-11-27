<?php

use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create(['email' => 'rina@mail.test', 'password' => 'rahasia123']);
});

function loginAs(string $email, string $password = 'rahasia123')
{
    return test()->postJson('/api/v1/auth/login', ['email' => $email, 'password' => $password]);
}

it('logs in with any email casing and returns a token', function () {
    $res = loginAs(' RINA@mail.test ')->assertOk();
    expect($res->json('data.user.id'))->toBe($this->user->id);
    expect($res->json('data.token_type'))->toBe('Bearer');
});

it('gives the same 422 for a wrong password and an unknown email', function () {
    $wrong = loginAs('rina@mail.test', 'salah12345')->assertUnprocessable()->json();
    $unknown = loginAs('nobody@mail.test')->assertUnprocessable()->json();
    expect($wrong)->toEqual($unknown)
        ->and($wrong['message'])->toBe('Email atau password salah.')
        ->and($wrong['errors']['email'][0])->toBe('Email atau password salah.');
});

it('returns the current user from /auth/me', function () {
    $token = loginAs('rina@mail.test')->json('data.token');
    $this->withToken($token)->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.email', 'rina@mail.test');
});

it('rejects /auth/me without a token as JSON 401', function () {
    $this->getJson('/api/v1/auth/me')->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
});

it('rejects an expired token', function () {
    $token = loginAs('rina@mail.test')->json('data.token');
    $this->travel(7)->days();
    $this->travel(1)->minutes();
    $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
});

it('logout revokes only the current token', function () {
    $first = loginAs('rina@mail.test')->json('data.token');
    $second = loginAs('rina@mail.test')->json('data.token');

    $this->withToken($first)->postJson('/api/v1/auth/logout')->assertNoContent();
    app('auth')->forgetGuards();

    $this->withToken($first)->getJson('/api/v1/auth/me')->assertUnauthorized();
    app('auth')->forgetGuards();
    $this->withToken($second)->getJson('/api/v1/auth/me')->assertOk();
});

it('rate limits login to 5 per minute per email and IP', function () {
    foreach (range(1, 5) as $i) {
        loginAs('rina@mail.test', 'salah12345')->assertUnprocessable();
    }
    loginAs('rina@mail.test', 'salah12345')->assertStatus(429)->assertJsonPath('code', 'TOO_MANY_REQUESTS');
});
