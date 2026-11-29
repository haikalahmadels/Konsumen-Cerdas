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

it('lists the 6 fraud modes with a description, idempotently', function () {
    $this->seed(MasterSeeder::class);
    $data = $this->getJson('/api/v1/fraud-modes')->assertOk()->json('data');
    expect($data)->toHaveCount(6)
        ->and(array_keys($data[0]))->toBe(['id', 'name', 'description'])
        ->and(array_column($data, 'name'))->toContain('Barang tidak dikirim', 'Transfer di luar platform', 'Barang palsu/KW')
        ->and(collect($data)->every(fn ($m) => $m['description'] !== ''))->toBeTrue();
});
