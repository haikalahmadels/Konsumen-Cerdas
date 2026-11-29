<?php

use App\Models\Assessment;
use App\Models\CommunityReport;
use App\Models\FraudMode;
use App\Models\Platform;
use App\Models\ProductCategory;
use App\Models\User;
use Database\Seeders\MasterSeeder;

beforeEach(function () {
    $this->seed(MasterSeeder::class);
    $this->admin = User::factory()->admin()->create();
});

function asMasterAdmin()
{
    return test()->actingAs(test()->admin, 'sanctum');
}

it('is admin only', function () {
    $this->getJson('/api/v1/admin/platforms')->assertUnauthorized();
    $this->actingAs(User::factory()->create(), 'sanctum')->postJson('/api/v1/admin/fraud-modes', ['name' => 'X'])->assertForbidden();
});

it('lists each resource with search and usage', function (string $resource, int $total) {
    $res = asMasterAdmin()->getJson("/api/v1/admin/{$resource}")->assertOk();
    expect($res->json('meta.total'))->toBe($total)->and($res->json('data.0'))->toHaveKeys(['id', 'name', 'in_use']);
})->with([['platforms', 4], ['product-categories', 6], ['fraud-modes', 6]]);

it('searches by name and returns descriptions for fraud modes only', function () {
    $res = asMasterAdmin()->getJson('/api/v1/admin/fraud-modes?search=phishing')->assertOk();
    expect($res->json('meta.total'))->toBe(1)->and($res->json('data.0'))->toHaveKey('description');
    expect(asMasterAdmin()->getJson('/api/v1/admin/platforms')->json('data.0'))->not->toHaveKey('description');
});

it('creates, renames and deletes an unused item', function () {
    $id = asMasterAdmin()->postJson('/api/v1/admin/fraud-modes', ['name' => 'Arisan bodong', 'description' => 'Uang arisan dibawa kabur.'])
        ->assertCreated()->assertJsonPath('data.in_use', false)->json('data.id');
    asMasterAdmin()->putJson("/api/v1/admin/fraud-modes/{$id}", ['name' => 'Arisan fiktif', 'description' => null])
        ->assertOk()->assertJsonPath('data.name', 'Arisan fiktif');
    asMasterAdmin()->deleteJson("/api/v1/admin/fraud-modes/{$id}")->assertNoContent();
    expect(FraudMode::find($id))->toBeNull();
});

it('keeps names unique, case-insensitively, except for the item itself', function () {
    asMasterAdmin()->postJson('/api/v1/admin/platforms', ['name' => 'marketplace'])->assertUnprocessable()->assertJsonValidationErrors('name');
    asMasterAdmin()->postJson('/api/v1/admin/platforms', ['name' => ''])->assertUnprocessable()->assertJsonValidationErrors('name');
    asMasterAdmin()->postJson('/api/v1/admin/platforms', ['name' => str_repeat('a', 101)])->assertUnprocessable();
    $id = Platform::where('name', 'Marketplace')->value('id');
    asMasterAdmin()->putJson("/api/v1/admin/platforms/{$id}", ['name' => 'Marketplace'])->assertOk();
});

it('refuses to delete an item in use with 409', function () {
    $platform = Platform::first();
    $category = ProductCategory::first();
    $mode = FraudMode::first();
    Assessment::create(['platform_id' => $platform->id, 'product_category_id' => $category->id, 'total_score' => 10, 'risk_level' => 'rendah']);
    CommunityReport::forceCreate(['user_id' => $this->admin->id, 'platform_id' => Platform::latest('id')->value('id'), 'product_category_id' => ProductCategory::latest('id')->value('id'), 'fraud_mode_id' => $mode->id, 'chronology' => str_repeat('x', 30)]);

    foreach ([['platforms', $platform->id], ['product-categories', $category->id], ['fraud-modes', $mode->id]] as [$resource, $id]) {
        asMasterAdmin()->deleteJson("/api/v1/admin/{$resource}/{$id}")->assertStatus(409)->assertJsonPath('code', 'MASTER_IN_USE');
    }
    expect(asMasterAdmin()->getJson('/api/v1/admin/fraud-modes')->json('data.0.in_use'))->toBeTrue();
    expect(FraudMode::find($mode->id))->not->toBeNull();
});

it('404s for an unknown resource or id', function () {
    asMasterAdmin()->getJson('/api/v1/admin/hewan')->assertNotFound();
    asMasterAdmin()->deleteJson('/api/v1/admin/platforms/9999')->assertNotFound();
});
