<?php

use App\Models\Assessment;
use App\Models\EduModule;
use App\Models\ModuleProgress;
use App\Models\Platform;
use App\Models\ProductCategory;
use App\Models\TestAttempt;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->user = User::factory()->create();
});

function submitted(User $user, string $type, float $score = 50, ?Carbon $at = null): TestAttempt
{
    return TestAttempt::create(['user_id' => $user->id, 'type' => $type, 'question_order' => [], 'score' => $score, 'started_at' => now(), 'submitted_at' => $at ?? now()]);
}

function completeModules(User $user, int $n): void
{
    EduModule::orderBy('sort_order')->take($n)->get()->each(fn ($m) => ModuleProgress::firstOrCreate(['user_id' => $user->id, 'edu_module_id' => $m->id], ['completed_at' => now()]));
}

function assessmentFor(User $user, Carbon $at): void
{
    $a = Assessment::create(['user_id' => $user->id, 'platform_id' => Platform::value('id'), 'product_category_id' => ProductCategory::value('id'), 'total_score' => 10, 'risk_level' => 'rendah']);
    $a->forceFill(['created_at' => $at])->save();
}

function progress()
{
    return test()->actingAs(test()->user, 'sanctum')->getJson('/api/v1/me/progress')->assertOk()->json('data');
}

it('starts with the pre-test as the next step', function () {
    expect(progress())->toMatchArray([
        'pretest_done' => false, 'modules_completed' => 0, 'modules_required' => 3, 'simulation_done' => null,
        'assessments_count' => 0, 'posttest_unlocked' => false, 'posttest_done' => false, 'sus_done' => false,
        'next_step' => 'Kerjakan pre-test dulu.',
    ]);
});

it('counts only assessments made after the pre-test', function () {
    assessmentFor($this->user, now()->subDay());
    submitted($this->user, 'pre');
    expect(progress()['assessments_count'])->toBe(0);
    assessmentFor($this->user, now()->addMinute());
    expect(progress()['assessments_count'])->toBe(1);
});

it('unlocks the post-test after 3 modules, 1 simulation and 1 assessment', function () {
    submitted($this->user, 'pre', at: now()->subHour());
    completeModules($this->user, 2);
    assessmentFor($this->user, now());
    expect(progress()['next_step'])->toBe('Selesaikan 1 modul edukasi lagi untuk membuka post-test.');

    $this->actingAs($this->user, 'sanctum')->postJson('/api/v1/tests/post/attempts')
        ->assertForbidden()
        ->assertJsonPath('code', 'POSTTEST_LOCKED')
        ->assertJsonPath('requirements.modules_completed', ['current' => 2, 'required' => 3, 'met' => false])
        ->assertJsonPath('requirements.assessments_count.met', true)
        ->assertJsonPath('requirements.simulation_done.met', false);

    completeModules($this->user, 3);
    expect(progress()['next_step'])->toBe('Selesaikan 1 sesi simulasi ulasan untuk membuka post-test.');
    finishSimulation($this->user);
    expect(progress())->toMatchArray(['posttest_unlocked' => true, 'next_step' => 'Kerjakan post-test.']);
    $this->actingAs($this->user, 'sanctum')->postJson('/api/v1/tests/post/attempts')->assertCreated();
});

it('asks for an assessment when modules are done', function () {
    submitted($this->user, 'pre');
    completeModules($this->user, 3);
    finishSimulation($this->user);
    expect(progress()['next_step'])->toBe('Lakukan 1 penilaian toko untuk membuka post-test.');
});

it('finishes with SUS and a thank-you', function () {
    submitted($this->user, 'pre', at: now()->subHour());
    submitted($this->user, 'post');
    expect(progress()['next_step'])->toBe('Isi kuesioner kepuasan (SUS).');
    $this->actingAs($this->user, 'sanctum')->postJson('/api/v1/sus-responses', ['q1' => 4, 'q2' => 2, 'q3' => 4, 'q4' => 2, 'q5' => 4, 'q6' => 2, 'q7' => 4, 'q8' => 2, 'q9' => 4, 'q10' => 2])
        ->assertCreated()->assertJsonPath('data.sus_score', 75);
    expect(progress())->toMatchArray(['sus_done' => true, 'next_step' => 'Semua langkah evaluasi selesai. Terima kasih!']);
});

it('locks SUS until the post-test and allows it once', function () {
    $body = array_combine(array_map(fn ($i) => "q{$i}", range(1, 10)), array_fill(0, 10, 3));
    $as = $this->actingAs($this->user, 'sanctum');
    $as->postJson('/api/v1/sus-responses', $body)->assertForbidden()->assertJsonPath('code', 'SUS_LOCKED');
    submitted($this->user, 'pre');
    submitted($this->user, 'post');
    $as->postJson('/api/v1/sus-responses', [...$body, 'q1' => 6])->assertUnprocessable()->assertJsonValidationErrors('q1');
    $as->postJson('/api/v1/sus-responses', $body)->assertCreated()->assertJsonPath('data.sus_score', 50);
    $as->postJson('/api/v1/sus-responses', $body)->assertStatus(409)->assertJsonPath('code', 'SUS_ALREADY_SUBMITTED');
});

it('locks module pages for signed-in users until the pre-test', function () {
    $this->actingAs($this->user, 'sanctum')->getJson('/api/v1/modules/hak-konsumen-dasar')->assertForbidden()->assertJsonPath('code', 'PRETEST_REQUIRED');
    $this->actingAs($this->user, 'sanctum')->postJson('/api/v1/modules/hak-konsumen-dasar/complete')->assertForbidden()->assertJsonPath('code', 'PRETEST_REQUIRED');
    $this->actingAs($this->user, 'sanctum')->getJson('/api/v1/modules')->assertOk();

    submitted($this->user, 'pre');
    $this->actingAs($this->user, 'sanctum')->getJson('/api/v1/modules/hak-konsumen-dasar')->assertOk();
});

it('never locks guests or admins', function () {
    $this->getJson('/api/v1/modules/hak-konsumen-dasar')->assertOk();
    $this->actingAs(User::factory()->admin()->create(), 'sanctum')->getJson('/api/v1/modules/hak-konsumen-dasar')->assertOk();
});

it('only counts a simulation session finished after the pre-test', function () {
    finishSimulation($this->user, now()->subDays(2));
    submitted($this->user, 'pre', at: now()->subDay());
    completeModules($this->user, 3);
    assessmentFor($this->user, now());
    expect(progress())->toMatchArray(['simulation_done' => false, 'posttest_unlocked' => false]);
    finishSimulation($this->user);
    expect(progress())->toMatchArray(['simulation_done' => true, 'posttest_unlocked' => true]);
});
