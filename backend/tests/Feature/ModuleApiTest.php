<?php

use App\Models\EduModule;
use App\Models\Platform;
use App\Models\ProductCategory;
use App\Models\RiskIndicator;
use App\Models\TestAttempt;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(fn () => $this->seed(DatabaseSeeder::class));

it('lists published modules for guests with null completion and no content', function () {
    $data = $this->getJson('/api/v1/modules')->assertOk()->json('data');
    expect($data)->toHaveCount(6);
    expect(array_keys($data[0]))->toBe(['id', 'slug', 'title', 'category', 'summary', 'reading_minutes', 'is_completed']);
    expect(array_unique(array_column($data, 'is_completed')))->toBe([null]);
});

it('filters by category and rejects unknown categories', function () {
    expect($this->getJson('/api/v1/modules?category=ulasan_palsu')->json('data'))->toHaveCount(1);
    $this->getJson('/api/v1/modules?category=xx')->assertUnprocessable()->assertJsonValidationErrors('category');
});

it('returns markdown content on the detail endpoint', function () {
    $this->getJson('/api/v1/modules/hak-konsumen-dasar')
        ->assertOk()
        ->assertJsonPath('data.slug', 'hak-konsumen-dasar')
        ->assertJsonPath('data.is_completed', null);
    expect($this->getJson('/api/v1/modules/hak-konsumen-dasar')->json('data.content'))->toContain('## Poin kunci');
});

it('completes a module idempotently and reflects it in the list', function () {
    $user = User::factory()->create();
    // F3: modules are locked for signed-in users until the pre-test is submitted
    TestAttempt::create(['user_id' => $user->id, 'type' => 'pre', 'question_order' => [], 'score' => 50, 'started_at' => now(), 'submitted_at' => now()]);
    $first = $this->actingAs($user, 'sanctum')->postJson('/api/v1/modules/ciri-toko-berisiko/complete')->assertOk();
    $second = $this->actingAs($user, 'sanctum')->postJson('/api/v1/modules/ciri-toko-berisiko/complete')->assertOk();

    expect($first->json('data.modules_completed'))->toBe(1)->and($second->json('data.modules_completed'))->toBe(1);
    expect($second->json('data.completed_at'))->toBe($first->json('data.completed_at'));
    expect(DB::table('module_progress')->count())->toBe(1);

    $list = collect($this->actingAs($user, 'sanctum')->getJson('/api/v1/modules')->json('data'))->pluck('is_completed', 'slug');
    expect($list['ciri-toko-berisiko'])->toBeTrue()->and($list['hak-konsumen-dasar'])->toBeFalse();
});

it('treats an invalid token on public reads as a guest', function () {
    $this->withToken('99|not-a-real-token')->getJson('/api/v1/modules')->assertOk()->assertJsonPath('data.0.is_completed', null);
});

it('hides unpublished modules from the public and from recommendations', function () {
    EduModule::where('slug', 'metode-pembayaran-aman')->update(['is_published' => false]);
    $this->getJson('/api/v1/modules/metode-pembayaran-aman')->assertNotFound()->assertJsonPath('code', 'NOT_FOUND');
    expect($this->getJson('/api/v1/modules')->json('data'))->toHaveCount(5);

    $answers = RiskIndicator::active()->with('options')->get()->map(fn ($i) => [
        'risk_indicator_id' => $i->id,
        'indicator_option_id' => ($i->code === 'I4' ? $i->options->last() : $i->options->first())->id,
    ])->all();
    $res = $this->postJson('/api/v1/assessments', ['platform_id' => Platform::value('id'), 'product_category_id' => ProductCategory::value('id'), 'answers' => $answers]);
    expect($res->json('data.recommended_modules'))->toBe([]);
});

it('recommends the linked module for a flagged answer', function () {
    $answers = RiskIndicator::active()->with('options')->get()->map(fn ($i) => [
        'risk_indicator_id' => $i->id,
        'indicator_option_id' => ($i->code === 'I4' ? $i->options->last() : $i->options->first())->id,
    ])->all();
    $res = $this->postJson('/api/v1/assessments', ['platform_id' => Platform::value('id'), 'product_category_id' => ProductCategory::value('id'), 'answers' => $answers]);
    expect($res->json('data.recommended_modules'))->toBe([['slug' => 'metode-pembayaran-aman', 'title' => 'Memilih Metode Pembayaran yang Aman']]);
});

it('requires login to complete a module', function () {
    $this->postJson('/api/v1/modules/ciri-toko-berisiko/complete')->assertUnauthorized();
});
