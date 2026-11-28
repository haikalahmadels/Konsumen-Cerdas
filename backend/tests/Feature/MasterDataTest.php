<?php

use Database\Seeders\MasterSeeder;

beforeEach(fn () => $this->seed(MasterSeeder::class));

it('lists platforms in seed order with only id and name', function () {
    $data = $this->getJson('/api/v1/platforms')->assertOk()->json('data');
    expect(array_column($data, 'name'))->toBe(['Marketplace', 'Media sosial', 'Website mandiri', 'Aplikasi chat']);
    expect(array_keys($data[0]))->toBe(['id', 'name']);
});

it('lists the 6 product categories', function () {
    $data = $this->getJson('/api/v1/product-categories')->assertOk()->json('data');
    expect(array_column($data, 'name'))->toBe(['Elektronik & gadget', 'Fashion', 'Kecantikan', 'Tiket & voucher', 'Makanan', 'Lainnya']);
});

it('is idempotent', function () {
    $this->seed(MasterSeeder::class);
    expect($this->getJson('/api/v1/platforms')->json('data'))->toHaveCount(4);
    expect($this->getJson('/api/v1/product-categories')->json('data'))->toHaveCount(6);
});
