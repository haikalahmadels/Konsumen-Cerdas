<?php

it('returns JSON 404 with NOT_FOUND for unknown API routes', function () {
    $this->getJson('/api/v1/does-not-exist')
        ->assertNotFound()
        ->assertJson(['code' => 'NOT_FOUND', 'message' => 'Data tidak ditemukan.']);
});

it('returns JSON even without an Accept header', function () {
    $response = $this->get('/api/v1/does-not-exist');
    $response->assertNotFound();
    expect($response->headers->get('Content-Type'))->toContain('application/json');
    expect($response->json('code'))->toBe('NOT_FOUND');
});

it('allows CORS only from the frontend origin', function () {
    $this->withHeaders([
        'Origin' => 'http://localhost:5173',
        'Access-Control-Request-Method' => 'POST',
    ])->options('/api/v1/auth/login')
        ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173');

    $evil = $this->withHeaders([
        'Origin' => 'http://evil.test',
        'Access-Control-Request-Method' => 'POST',
    ])->options('/api/v1/auth/login');
    // A single allowed origin is always sent as-is; the browser then blocks any other site.
    expect($evil->headers->get('Access-Control-Allow-Origin'))->not->toBe('http://evil.test')->not->toBe('*');
});
