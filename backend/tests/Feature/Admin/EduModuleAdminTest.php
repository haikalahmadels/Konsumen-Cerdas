<?php

use App\Models\EduModule;
use App\Models\TestAttempt;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->admin = User::factory()->admin()->create();
});

function moduleBody(array $overrides = []): array
{
    return array_merge([
        'title' => 'Belanja Aman Saat Harbolnas',
        'slug' => 'belanja-aman-harbolnas',
        'category' => 'toko_berisiko',
        'summary' => 'Tips belanja saat promo besar.',
        'content' => "## Poin kunci\n\n- Cek toko dulu.",
        'reading_minutes' => 3,
        'sort_order' => 7,
        'is_published' => true,
    ], $overrides);
}

it('forbids regular users', function () {
    $this->actingAs(User::factory()->create(), 'sanctum')->getJson('/api/v1/admin/modules')->assertForbidden();
});

it('lists all modules including unpublished, paginated and searchable', function () {
    EduModule::where('slug', 'kewajiban-penjual')->update(['is_published' => false]);
    $as = $this->actingAs($this->admin, 'sanctum');

    $all = $as->getJson('/api/v1/admin/modules')->assertOk();
    expect($all->json('meta.total'))->toBe(6)->and($all->json('data.0'))->toHaveKeys(['content', 'is_published', 'sort_order']);
    expect(array_column($as->getJson('/api/v1/admin/modules?search=ulasan')->json('data'), 'slug'))->toBe(['mengenali-ulasan-palsu']);
});

it('creates a module that appears publicly', function () {
    $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/admin/modules', moduleBody())->assertCreated();
    app('auth')->forgetGuards();
    $this->getJson('/api/v1/modules/belanja-aman-harbolnas')->assertOk();
});

it('validates slugs', function (string $slug, string $message) {
    $this->actingAs($this->admin, 'sanctum')
        ->postJson('/api/v1/admin/modules', moduleBody(['slug' => $slug]))
        ->assertUnprocessable()
        ->assertJsonPath('errors.slug.0', $message);
})->with([
    'spaces and capitals' => ['Hak Konsumen', 'Slug hanya boleh huruf kecil, angka, dan tanda hubung.'],
    'duplicate' => ['hak-konsumen-dasar', 'Slug ini sudah dipakai materi lain.'],
]);

it('keeps progress when the slug changes', function () {
    $user = User::factory()->create();
    // F3: modules are locked for signed-in users until the pre-test is submitted
    TestAttempt::create(['user_id' => $user->id, 'type' => 'pre', 'question_order' => [], 'score' => 50, 'started_at' => now(), 'submitted_at' => now()]);
    $this->actingAs($user, 'sanctum')->postJson('/api/v1/modules/ciri-toko-berisiko/complete')->assertOk();
    $module = EduModule::where('slug', 'ciri-toko-berisiko')->first();

    $this->actingAs($this->admin, 'sanctum')
        ->putJson("/api/v1/admin/modules/{$module->id}", moduleBody(['slug' => 'toko-berisiko', 'title' => $module->title]))
        ->assertOk();

    expect(DB::table('module_progress')->count())->toBe(1);
    app('auth')->forgetGuards();
    $this->getJson('/api/v1/modules/toko-berisiko')->assertOk();
    $this->getJson('/api/v1/modules/ciri-toko-berisiko')->assertNotFound();
});

it('soft-deletes a module', function () {
    $id = EduModule::where('slug', 'langkah-komplain')->value('id');
    $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/v1/admin/modules/{$id}")->assertNoContent();
    app('auth')->forgetGuards();
    $this->getJson('/api/v1/modules/langkah-komplain')->assertNotFound();
    expect(EduModule::withTrashed()->find($id)->trashed())->toBeTrue();
});

it('rejects null numbers and flags with field errors instead of a 500', function (string $field) {
    $this->actingAs($this->admin, 'sanctum')
        ->postJson('/api/v1/admin/modules', moduleBody([$field => null]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with(['reading_minutes', 'sort_order', 'is_published']);

it('uses column defaults when optional numbers are omitted', function () {
    $body = moduleBody();
    unset($body['reading_minutes'], $body['sort_order'], $body['is_published']);
    $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/admin/modules', $body)->assertCreated()
        ->assertJsonPath('data.reading_minutes', 5)
        ->assertJsonPath('data.is_published', true);
});

it('rejects a slug that only a soft-deleted module uses, and uppercase-only slugs', function () {
    EduModule::where('slug', 'langkah-komplain')->first()->delete();
    $as = $this->actingAs($this->admin, 'sanctum');
    $as->postJson('/api/v1/admin/modules', moduleBody(['slug' => 'langkah-komplain']))->assertUnprocessable()->assertJsonValidationErrors('slug');
    $as->postJson('/api/v1/admin/modules', moduleBody(['slug' => 'HAKKONSUMEN']))->assertUnprocessable()->assertJsonValidationErrors('slug');
});
