<?php

use App\Models\ComplaintTemplate;
use App\Models\User;
use Database\Seeders\ComplaintTemplateSeeder;

beforeEach(function () {
    $this->seed(ComplaintTemplateSeeder::class);
    $this->admin = User::factory()->admin()->create();
});

function asTemplateAdmin()
{
    return test()->actingAs(test()->admin, 'sanctum');
}

function templateBody(array $over = []): array
{
    return ['name' => 'Template uji', 'target' => 'penjual', 'body' => "Kepada {{nama_toko}}\nDari {{nama_pengirim}}", 'legal_basis' => 'UU No. 8 Tahun 1999 Pasal 4', 'is_active' => true, ...$over];
}

it('is admin only', function () {
    $this->getJson('/api/v1/admin/complaint-templates')->assertUnauthorized();
    $this->actingAs(User::factory()->create(), 'sanctum')->getJson('/api/v1/admin/complaint-templates')->assertForbidden();
});

it('lists all templates including inactive ones, with search', function () {
    ComplaintTemplate::first()->update(['is_active' => false]);
    $res = asTemplateAdmin()->getJson('/api/v1/admin/complaint-templates')->assertOk();
    expect($res->json('meta.total'))->toBe(5)
        ->and(array_keys($res->json('data.0')))->toContain('body', 'placeholders', 'is_active');
    expect(asTemplateAdmin()->getJson('/api/v1/admin/complaint-templates?search=Ketua Badan')->json('meta.total'))->toBe(1);
});

it('creates, updates and soft-deletes a template', function () {
    $res = asTemplateAdmin()->postJson('/api/v1/admin/complaint-templates', templateBody())->assertCreated()
        ->assertJsonPath('data.placeholders', ['nama_toko', 'nama_pengirim']);
    $id = $res->json('data.id');
    asTemplateAdmin()->putJson("/api/v1/admin/complaint-templates/{$id}", templateBody(['name' => 'Diubah', 'is_active' => false]))
        ->assertOk()->assertJsonPath('data.name', 'Diubah')->assertJsonPath('data.is_active', false);
    asTemplateAdmin()->deleteJson("/api/v1/admin/complaint-templates/{$id}")->assertNoContent();
    expect(ComplaintTemplate::withTrashed()->find($id)->trashed())->toBeTrue();
});

it('validates fields and placeholders', function () {
    asTemplateAdmin()->postJson('/api/v1/admin/complaint-templates', templateBody(['name' => '', 'target' => 'teman']))
        ->assertUnprocessable()->assertJsonValidationErrors(['name', 'target']);
    asTemplateAdmin()->postJson('/api/v1/admin/complaint-templates', templateBody(['body' => 'Tanpa isian']))
        ->assertUnprocessable()->assertJsonValidationErrors('body');
    $res = asTemplateAdmin()->postJson('/api/v1/admin/complaint-templates', templateBody(['body' => '{{nama}} {{Nama Toko}} {{x-y}}']))
        ->assertUnprocessable();
    expect($res->json('errors.body.0'))->toContain('Nama Toko', 'x-y');
});
