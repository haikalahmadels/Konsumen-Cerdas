<?php

use App\Models\IndicatorOption;
use App\Models\Platform;
use App\Models\ProductCategory;
use App\Models\RiskIndicator;
use App\Models\User;
use Database\Seeders\IndicatorSeeder;
use Database\Seeders\MasterSeeder;

beforeEach(function () {
    $this->seed([MasterSeeder::class, IndicatorSeeder::class]);
    $this->admin = User::factory()->admin()->create();
});

function ahpWeights(): array
{
    $values = ['I1' => 0.1210, 'I2' => 0.1385, 'I3' => 0.2044, 'I4' => 0.2967, 'I5' => 0.1263, 'I6' => 0.1131];

    return collect($values)->map(fn ($w, $code) => ['id' => RiskIndicator::where('code', $code)->value('id'), 'weight' => $w])->values()->all();
}

function safeAnswers(): array
{
    return RiskIndicator::active()->with('options')->get()
        ->map(fn ($i) => ['risk_indicator_id' => $i->id, 'indicator_option_id' => $i->options->first()->id])
        ->all();
}

function assessmentBody(array $answers): array
{
    return ['platform_id' => Platform::value('id'), 'product_category_id' => ProductCategory::value('id'), 'answers' => $answers];
}

it('forbids regular users on every admin indicator route', function (string $method, string $uri) {
    $id = RiskIndicator::value('id');
    $this->actingAs(User::factory()->create(), 'sanctum')
        ->json($method, str_replace('{id}', $id, $uri))
        ->assertForbidden();
})->with([
    ['GET', '/api/v1/admin/risk-indicators'],
    ['POST', '/api/v1/admin/risk-indicators'],
    ['PUT', '/api/v1/admin/risk-indicators/{id}'],
    ['DELETE', '/api/v1/admin/risk-indicators/{id}'],
    ['PUT', '/api/v1/admin/risk-indicators/weights'],
    ['POST', '/api/v1/admin/risk-indicators/{id}/options'],
]);

it('lists all indicators with full option fields and the active weight total', function () {
    RiskIndicator::where('code', 'I6')->update(['is_active' => false]);
    $res = $this->actingAs($this->admin, 'sanctum')->getJson('/api/v1/admin/risk-indicators')->assertOk();

    expect($res->json('data'))->toHaveCount(6);
    expect($res->json('meta.weight_total'))->toEqual(0.9);
    expect($res->json('data.3.options.3'))->toMatchArray(['label' => 'Transfer ke rekening pribadi', 'risk_value' => 100, 'red_flag_key' => 'personal_account']);
});

it('updates all weights at once and keeps old results on their snapshot', function () {
    $old = $this->postJson('/api/v1/assessments', assessmentBody(safeAnswers()))->json('data');

    $this->actingAs($this->admin, 'sanctum')
        ->putJson('/api/v1/admin/risk-indicators/weights', ['weights' => ahpWeights(), 'consistency_ratio' => 0.064, 'note' => 'AHP 4 pakar'])
        ->assertOk();
    expect(RiskIndicator::where('code', 'I4')->value('weight'))->toEqual(0.2967);

    $again = $this->getJson("/api/v1/assessments/{$old['uuid']}")->json('data');
    expect($again['answers'])->toEqual($old['answers'])->and($again['total_score'])->toEqual($old['total_score']);
});

it('rejects invalid weight updates', function (array $body, string $expect) {
    $res = $this->actingAs($this->admin, 'sanctum')->putJson('/api/v1/admin/risk-indicators/weights', $body)->assertUnprocessable();
    $expect === 'WEIGHTS_SUM_INVALID'
        ? expect($res->json('code'))->toBe($expect)
        : expect($res->json("errors.{$expect}.0"))->not->toBeNull();
})->with([
    'CR too high' => [fn () => ['weights' => ahpWeights(), 'consistency_ratio' => 0.12], 'consistency_ratio'],
    'missing an active indicator' => [fn () => ['weights' => array_slice(ahpWeights(), 0, 5), 'consistency_ratio' => 0.05], 'weights'],
    'sum is 0.9' => [fn () => ['weights' => array_map(fn ($w) => [...$w, 'weight' => 0.15], ahpWeights()), 'consistency_ratio' => 0.05], 'WEIGHTS_SUM_INVALID'],
]);

it('soft-deletes an indicator without breaking old results', function () {
    $uuid = $this->postJson('/api/v1/assessments', assessmentBody(safeAnswers()))->json('data.uuid');
    $i6 = RiskIndicator::where('code', 'I6')->first();

    $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/v1/admin/risk-indicators/{$i6->id}")->assertNoContent();

    expect(array_column($this->getJson('/api/v1/risk-indicators')->json('data'), 'code'))->not->toContain('I6');
    expect(array_column($this->getJson("/api/v1/assessments/{$uuid}")->json('data.answers'), 'code'))->toContain('I6');
});

it('creates, updates and deletes options; deleted options cannot be answered', function () {
    $i1 = RiskIndicator::where('code', 'I1')->first();
    $as = $this->actingAs($this->admin, 'sanctum');

    $id = $as->postJson("/api/v1/admin/risk-indicators/{$i1->id}/options", ['label' => 'Baru dibuat minggu ini', 'risk_value' => 90, 'explanation' => 'Sangat baru.'])
        ->assertCreated()->json('data.id');
    $as->putJson("/api/v1/admin/indicator-options/{$id}", ['label' => 'Baru dibuat minggu ini', 'risk_value' => 85])
        ->assertOk()->assertJsonPath('data.risk_value', 85);
    $as->postJson("/api/v1/admin/risk-indicators/{$i1->id}/options", ['label' => 'X', 'risk_value' => 101, 'red_flag_key' => 'nope'])
        ->assertUnprocessable()->assertJsonValidationErrors(['risk_value', 'red_flag_key']);

    $as->deleteJson("/api/v1/admin/indicator-options/{$id}")->assertNoContent();
    expect(IndicatorOption::withTrashed()->find($id)->trashed())->toBeTrue();

    $answers = safeAnswers();
    $answers[0]['indicator_option_id'] = $id;
    app('auth')->forgetGuards();
    $this->postJson('/api/v1/assessments', assessmentBody($answers))->assertUnprocessable();
});

it('creates and updates an indicator with unique codes', function () {
    $as = $this->actingAs($this->admin, 'sanctum');
    $id = $as->postJson('/api/v1/admin/risk-indicators', ['code' => 'I7', 'question' => 'Apakah ada garansi?', 'weight' => 0, 'is_active' => false])
        ->assertCreated()->json('data.id');
    $as->postJson('/api/v1/admin/risk-indicators', ['code' => 'I7', 'question' => 'Duplikat', 'weight' => 0])
        ->assertUnprocessable()->assertJsonValidationErrors('code');
    $as->putJson("/api/v1/admin/risk-indicators/{$id}", ['code' => 'I7', 'question' => 'Apakah toko memberi garansi?', 'weight' => 0.12345])
        ->assertUnprocessable()->assertJsonValidationErrors('weight');
    $as->putJson("/api/v1/admin/risk-indicators/{$id}", ['code' => 'I7', 'question' => 'Apakah toko memberi garansi?', 'weight' => 0])
        ->assertOk()->assertJsonPath('data.question', 'Apakah toko memberi garansi?');
});
