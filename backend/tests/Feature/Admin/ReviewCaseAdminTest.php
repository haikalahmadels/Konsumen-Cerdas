<?php

use App\Models\EduModule;
use App\Models\ReviewAttempt;
use App\Models\ReviewCase;
use App\Models\User;
use Database\Seeders\ModuleSeeder;
use Database\Seeders\ReviewCaseSeeder;

beforeEach(function () {
    $this->seed([ModuleSeeder::class, ReviewCaseSeeder::class]);
    $this->admin = User::factory()->admin()->create();
});

function asAdmin()
{
    return test()->actingAs(test()->admin, 'sanctum');
}

function caseBody(array $over = []): array
{
    return [
        'reviewer_name' => 'tika', 'product_name' => 'Payung Lipat Teduh', 'rating' => 5,
        'review_text' => 'Payungnya ringan dan muat di tas kecil.', 'posted_label' => '2 hari lalu',
        'is_fake' => true, 'red_flags' => ['pujian_generik'], 'explanation' => 'Penjelasan.',
        'edu_module_id' => EduModule::value('id'), 'is_active' => true, ...$over,
    ];
}

it('lists cases with the answer key, filter and search, and marks cases in use', function () {
    $res = asAdmin()->getJson('/api/v1/admin/review-cases?is_fake=1&per_page=50')->assertOk();
    expect($res->json('meta.total'))->toBe(15)
        ->and(collect($res->json('data'))->every(fn ($c) => $c['is_fake'] === true))->toBeTrue()
        ->and(array_keys($res->json('data.0')))->toContain('red_flags', 'explanation', 'in_use')
        ->and($res->json('meta.red_flag_options'))->toHaveCount(10)
        ->and($res->json('meta.red_flag_options.0'))->toBe(['tag' => 'pujian_generik', 'label' => 'Pujian umum tanpa isi']);
    expect(asAdmin()->getJson('/api/v1/admin/review-cases?search=Kipas Angin')->json('meta.total'))->toBe(1);
});

it('creates a case and validates its fields', function () {
    asAdmin()->postJson('/api/v1/admin/review-cases', caseBody())->assertCreated()->assertJsonPath('data.red_flags', ['pujian_generik']);
    asAdmin()->postJson('/api/v1/admin/review-cases', caseBody(['rating' => 6, 'red_flags' => ['bukan_tag']]))
        ->assertUnprocessable()->assertJsonValidationErrors(['rating', 'red_flags.0']);
    asAdmin()->postJson('/api/v1/admin/review-cases', caseBody(['red_flags' => []]))->assertUnprocessable()->assertJsonValidationErrors('red_flags');
    asAdmin()->postJson('/api/v1/admin/review-cases', caseBody(['is_fake' => false, 'red_flags' => ['akun_baru']]))
        ->assertUnprocessable()->assertJsonValidationErrors('red_flags');
});

it('freezes a case once it has been answered', function () {
    $case = ReviewCase::where('is_fake', true)->first();
    $attempt = ReviewAttempt::create(['total_items' => 10, 'started_at' => now()]);
    $attempt->items()->create(['review_case_id' => $case->id, 'position' => 1, 'answer_is_fake' => true, 'is_correct' => true]);
    $body = fn (array $over) => caseBody([...collect($case->only(['reviewer_name', 'product_name', 'rating', 'review_text', 'posted_label', 'is_fake', 'red_flags', 'explanation', 'edu_module_id', 'is_active']))->all(), ...$over]);

    asAdmin()->putJson("/api/v1/admin/review-cases/{$case->id}", $body(['review_text' => 'Teks baru']))
        ->assertStatus(409)->assertJsonPath('code', 'REVIEW_CASE_IN_USE');
    asAdmin()->putJson("/api/v1/admin/review-cases/{$case->id}", $body(['is_active' => false, 'explanation' => 'Penjelasan baru']))->assertOk();
    asAdmin()->putJson("/api/v1/admin/review-cases/{$case->id}", $body(['is_active' => false, 'explanation' => 'Penjelasan baru', 'red_flags' => array_reverse($case->red_flags)]))->assertOk();
    expect($case->fresh())->is_active->toBeFalse()->explanation->toBe('Penjelasan baru');
});

it('soft deletes without breaking old sessions', function () {
    $case = ReviewCase::first();
    asAdmin()->deleteJson("/api/v1/admin/review-cases/{$case->id}")->assertNoContent();
    expect(ReviewCase::withTrashed()->find($case->id)->trashed())->toBeTrue();
});

it('is admin only', function () {
    $this->actingAs(User::factory()->create(), 'sanctum')->getJson('/api/v1/admin/review-cases')->assertForbidden();
});
