<?php

use App\Models\ComplaintDraft;
use App\Models\ComplaintTemplate;
use App\Models\User;
use Database\Seeders\ComplaintTemplateSeeder;

beforeEach(function () {
    $this->seed(ComplaintTemplateSeeder::class);
    $this->tpl = ComplaintTemplate::first();
    $this->user = User::factory()->create();
});

function draftBody(array $over = []): array
{
    return ['title' => 'Komplain earbuds November', 'complaint_template_id' => test()->tpl->id, 'form_data' => ['nama_pengirim' => 'Rina'], ...$over];
}

function asOwner()
{
    return test()->actingAs(test()->user, 'sanctum');
}

it('requires sign-in', function () {
    $this->getJson('/api/v1/me/complaint-drafts')->assertUnauthorized();
    $this->postJson('/api/v1/me/complaint-drafts', draftBody())->assertUnauthorized();
});

it('creates, lists, shows, updates and deletes own drafts', function () {
    $res = asOwner()->postJson('/api/v1/me/complaint-drafts', draftBody())->assertCreated();
    expect($res->json('data.title'))->toBe('Komplain earbuds November')
        ->and($res->json('data.complaint_template'))->toMatchArray(['id' => $this->tpl->id, 'name' => $this->tpl->name])
        ->and($res->json('data.complaint_template.placeholders'))->toContain('nama_pengirim')
        ->and($res->json('data.template_active'))->toBeTrue()
        ->and($res->json('data.form_data'))->toBe(['nama_pengirim' => 'Rina'])
        ->and($res->json('data.created_at'))->toMatch('/^\d{4}-\d\d-\d\dT.*[+-]\d\d:\d\d$/');
    $id = $res->json('data.id');

    $list = asOwner()->getJson('/api/v1/me/complaint-drafts')->assertOk();
    expect($list->json('data'))->toHaveCount(1)->and($list->json('meta.total'))->toBe(1);

    asOwner()->getJson("/api/v1/me/complaint-drafts/{$id}")->assertOk()->assertJsonPath('data.id', $id);
    asOwner()->putJson("/api/v1/me/complaint-drafts/{$id}", draftBody(['title' => 'Baru', 'form_data' => ['kronologi' => 'x']]))
        ->assertOk()->assertJsonPath('data.title', 'Baru')->assertJsonPath('data.form_data', ['kronologi' => 'x']);
    asOwner()->deleteJson("/api/v1/me/complaint-drafts/{$id}")->assertNoContent();
    expect(ComplaintDraft::count())->toBe(0);
});

it('hides other users drafts', function () {
    $draft = User::factory()->create()->complaintDrafts()->create(['complaint_template_id' => $this->tpl->id, 'title' => 'x', 'form_data' => []]);
    asOwner()->getJson("/api/v1/me/complaint-drafts/{$draft->id}")->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');
    asOwner()->putJson("/api/v1/me/complaint-drafts/{$draft->id}", draftBody())->assertForbidden();
    asOwner()->deleteJson("/api/v1/me/complaint-drafts/{$draft->id}")->assertForbidden();
    expect(asOwner()->getJson('/api/v1/me/complaint-drafts')->json('data'))->toBe([]);
    asOwner()->getJson('/api/v1/me/complaint-drafts/99999')->assertNotFound();
});

it('validates title and form data like the letter api', function () {
    asOwner()->postJson('/api/v1/me/complaint-drafts', draftBody(['title' => str_repeat('a', 151)]))->assertUnprocessable()->assertJsonValidationErrors('title');
    asOwner()->postJson('/api/v1/me/complaint-drafts', draftBody(['title' => '']))->assertUnprocessable()->assertJsonValidationErrors('title');
    asOwner()->postJson('/api/v1/me/complaint-drafts', draftBody(['form_data' => ['asal' => 'x']]))->assertUnprocessable()->assertJsonValidationErrors('form_data');
});

it('caps drafts at 50 per user', function () {
    foreach (range(1, 50) as $i) {
        $this->user->complaintDrafts()->create(['complaint_template_id' => $this->tpl->id, 'title' => "d{$i}", 'form_data' => []]);
    }
    asOwner()->postJson('/api/v1/me/complaint-drafts', draftBody())->assertUnprocessable()->assertJsonPath('message', 'Batas 50 draf tercapai.');
    $first = $this->user->complaintDrafts()->first();
    asOwner()->putJson("/api/v1/me/complaint-drafts/{$first->id}", draftBody())->assertOk();
});

it('keeps a draft working after its template is deactivated or deleted', function () {
    $id = asOwner()->postJson('/api/v1/me/complaint-drafts', draftBody())->json('data.id');
    $this->tpl->update(['is_active' => false]);
    asOwner()->getJson("/api/v1/me/complaint-drafts/{$id}")->assertOk()->assertJsonPath('data.template_active', false);
    asOwner()->putJson("/api/v1/me/complaint-drafts/{$id}", draftBody(['title' => 'Tetap']))->assertOk();
    $this->tpl->delete();
    asOwner()->getJson("/api/v1/me/complaint-drafts/{$id}")->assertOk()
        ->assertJsonPath('data.template_active', false)->assertJsonPath('data.complaint_template.id', $this->tpl->id);
    asOwner()->postJson('/api/v1/complaint-letters/pdf', ['complaint_template_id' => $this->tpl->id, 'form_data' => []])->assertOk();
});
