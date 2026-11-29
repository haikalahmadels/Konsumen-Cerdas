<?php

use App\Models\CommunityReport;
use App\Models\FraudMode;
use App\Models\Platform;
use App\Models\ProductCategory;
use App\Models\User;
use Database\Seeders\MasterSeeder;

beforeEach(function () {
    $this->seed(MasterSeeder::class);
    $this->user = User::factory()->create();
});

function reportBody(array $over = []): array
{
    return [
        'platform_id' => Platform::value('id'), 'product_category_id' => ProductCategory::value('id'), 'fraud_mode_id' => FraudMode::value('id'),
        'chronology' => 'Penjual meminta transfer langsung ke rekening pribadi, lalu akunnya menghilang.',
        'loss_amount' => 350000, 'store_name' => 'Gadget Murah Official', ...$over,
    ];
}

function asReporter(?User $u = null)
{
    return test()->actingAs($u ?? test()->user, 'sanctum');
}

function pastReport(User $u, $at): void
{
    $r = CommunityReport::forceCreate([...reportBody(), 'user_id' => $u->id]);
    $r->forceFill(['created_at' => $at])->save();
}

it('requires sign-in', function () {
    $this->postJson('/api/v1/community-reports', reportBody())->assertUnauthorized();
    $this->getJson('/api/v1/me/community-reports')->assertUnauthorized();
});

it('stores a pending report and ignores status fields sent by the client', function () {
    $res = asReporter()->postJson('/api/v1/community-reports', reportBody(['status' => 'approved', 'reviewed_by' => $this->user->id, 'is_seed' => true]))
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.message', 'Terima kasih. Laporan Anda akan ditinjau admin sebelum masuk statistik.');
    expect(array_keys($res->json('data')))->toBe(['id', 'status', 'message', 'created_at']);
    $r = CommunityReport::first();
    expect($r->status)->toBe('pending')->and($r->reviewed_by)->toBeNull()->and($r->is_seed)->toBeFalse()
        ->and($r->user_id)->toBe($this->user->id)->and((float) $r->loss_amount)->toBe(350000.0);
});

it('accepts a report without the optional fields', function () {
    asReporter()->postJson('/api/v1/community-reports', reportBody(['loss_amount' => null, 'store_name' => null]))->assertCreated();
    expect(CommunityReport::first()->store_name)->toBeNull();
});

it('validates the report', function (array $over, string $field) {
    asReporter()->postJson('/api/v1/community-reports', reportBody($over))->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    'missing platform' => [['platform_id' => null], 'platform_id'],
    'unknown category' => [['product_category_id' => 9999], 'product_category_id'],
    'unknown mode' => [['fraud_mode_id' => 9999], 'fraud_mode_id'],
    'short chronology' => [['chronology' => str_repeat('a', 29)], 'chronology'],
    'padded chronology' => [['chronology' => str_repeat(' ', 40).'abc'], 'chronology'],
    'long chronology' => [['chronology' => str_repeat('a', 1001)], 'chronology'],
    'negative loss' => [['loss_amount' => -1], 'loss_amount'],
    'huge loss' => [['loss_amount' => 1000000000], 'loss_amount'],
    'long store' => [['store_name' => str_repeat('a', 151)], 'store_name'],
]);

it('allows 5 reports per rolling 24 hours per user', function () {
    pastReport($this->user, now()->subHours(25)); // outside the window
    foreach (range(1, 5) as $i) {
        asReporter()->postJson('/api/v1/community-reports', reportBody())->assertCreated();
    }
    asReporter()->postJson('/api/v1/community-reports', reportBody())
        ->assertStatus(429)->assertJsonPath('code', 'TOO_MANY_REQUESTS')
        ->assertJsonPath('message', 'Batas 5 laporan per hari tercapai. Coba lagi besok.');
    asReporter(User::factory()->create())->postJson('/api/v1/community-reports', reportBody())->assertCreated();
});

it('lists only my reports, newest first, with names and the store name', function () {
    pastReport($this->user, now()->subDays(2));
    pastReport(User::factory()->create(), now());
    asReporter()->postJson('/api/v1/community-reports', reportBody(['store_name' => 'Toko Baru']))->assertCreated();

    $res = asReporter()->getJson('/api/v1/me/community-reports')->assertOk();
    expect($res->json('data'))->toHaveCount(2)
        ->and($res->json('meta.total'))->toBe(2)
        ->and($res->json('data.0.store_name'))->toBe('Toko Baru')
        ->and(array_keys($res->json('data.0')))->toBe(['id', 'platform', 'product_category', 'fraud_mode', 'store_name', 'chronology', 'loss_amount', 'status', 'admin_note', 'created_at'])
        ->and($res->json('data.0.fraud_mode'))->toHaveKeys(['id', 'name'])
        ->and($res->json('data.0.loss_amount'))->toBe(350000);
});
