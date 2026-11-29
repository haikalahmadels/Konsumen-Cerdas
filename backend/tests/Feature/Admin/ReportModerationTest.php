<?php

use App\Models\CommunityReport;
use App\Models\FraudMode;
use App\Models\Platform;
use App\Models\ProductCategory;
use App\Models\User;
use Database\Seeders\MasterSeeder;

beforeEach(function () {
    $this->seed(MasterSeeder::class);
    $this->admin = User::factory()->admin()->create();
    $this->reporter = User::factory()->create(['name' => 'Rina']);
});

function moderationReport(string $status = 'pending'): CommunityReport
{
    return CommunityReport::forceCreate([
        'user_id' => test()->reporter->id, 'platform_id' => Platform::value('id'), 'product_category_id' => ProductCategory::value('id'),
        'fraud_mode_id' => FraudMode::value('id'), 'store_name' => 'Toko Rahasia', 'chronology' => str_repeat('Kronologi. ', 4),
        'loss_amount' => 120000, 'status' => $status,
    ]);
}

function asModerator()
{
    return test()->actingAs(test()->admin, 'sanctum');
}

it('is admin only', function () {
    $r = moderationReport();
    $this->actingAs($this->reporter, 'sanctum')->getJson('/api/v1/admin/community-reports')->assertForbidden();
    $this->actingAs($this->reporter, 'sanctum')->patchJson("/api/v1/admin/community-reports/{$r->id}", ['status' => 'approved'])->assertForbidden();
    expect($r->fresh()->status)->toBe('pending');
});

it('lists pending reports by default, with store name and reporter', function () {
    moderationReport();
    moderationReport('approved');
    $res = asModerator()->getJson('/api/v1/admin/community-reports')->assertOk();
    expect($res->json('meta.total'))->toBe(1)
        ->and($res->json('data.0'))->toMatchArray(['status' => 'pending', 'store_name' => 'Toko Rahasia', 'user' => ['id' => $this->reporter->id, 'name' => 'Rina'], 'reviewed_by' => null, 'reviewed_at' => null, 'loss_amount' => 120000])
        ->and($res->json('data.0.fraud_mode'))->toHaveKeys(['id', 'name']);
    expect(asModerator()->getJson('/api/v1/admin/community-reports?status=approved')->json('meta.total'))->toBe(1);
    asModerator()->getJson('/api/v1/admin/community-reports?status=lain')->assertUnprocessable();
});

it('approves a report and records the reviewer', function () {
    $r = moderationReport();
    asModerator()->patchJson("/api/v1/admin/community-reports/{$r->id}", ['status' => 'approved'])
        ->assertOk()->assertJsonPath('data.status', 'approved')->assertJsonPath('data.reviewed_by', $this->admin->id);
    $r->refresh();
    expect($r->reviewed_by)->toBe($this->admin->id)->and($r->reviewed_at)->not->toBeNull();
});

it('needs a note to reject, up to 500 characters', function () {
    $r = moderationReport();
    asModerator()->patchJson("/api/v1/admin/community-reports/{$r->id}", ['status' => 'rejected'])->assertUnprocessable()->assertJsonValidationErrors('admin_note');
    asModerator()->patchJson("/api/v1/admin/community-reports/{$r->id}", ['status' => 'rejected', 'admin_note' => str_repeat('a', 501)])->assertUnprocessable();
    asModerator()->patchJson("/api/v1/admin/community-reports/{$r->id}", ['status' => 'pending'])->assertUnprocessable()->assertJsonValidationErrors('status');
    asModerator()->patchJson("/api/v1/admin/community-reports/{$r->id}", ['status' => 'rejected', 'admin_note' => 'Kronologi kurang jelas.'])
        ->assertOk()->assertJsonPath('data.admin_note', 'Kronologi kurang jelas.');
});
