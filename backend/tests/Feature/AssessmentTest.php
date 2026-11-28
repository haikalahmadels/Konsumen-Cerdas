<?php

use App\Models\Assessment;
use App\Models\IndicatorOption;
use App\Models\Platform;
use App\Models\ProductCategory;
use App\Models\RiskIndicator;
use App\Models\User;
use Database\Seeders\IndicatorSeeder;
use Database\Seeders\MasterSeeder;

beforeEach(function () {
    $this->seed([MasterSeeder::class, IndicatorSeeder::class]);
});

// Option id by indicator code and option label, so tests don't depend on auto-increment ids.
function opt(string $code, string $label): array
{
    $indicator = RiskIndicator::where('code', $code)->firstOrFail();

    return ['risk_indicator_id' => $indicator->id, 'indicator_option_id' => $indicator->options()->where('label', $label)->firstOrFail()->id];
}

function apiExampleBody(array $overrides = []): array
{
    return array_merge([
        'platform_id' => Platform::where('name', 'Media sosial')->value('id'),
        'product_category_id' => ProductCategory::where('name', 'Elektronik & gadget')->value('id'),
        'store_name' => 'Gadget Murah Official',
        'answers' => [
            opt('I1', '2 tahun atau lebih'),
            opt('I2', 'Lengkap dan terverifikasi'),
            opt('I3', 'Bervariasi dan ada foto asli'),
            opt('I4', 'Transfer ke rekening pribadi'),
            opt('I5', 'Wajar'),
            opt('I6', 'Ada'),
        ],
    ], $overrides);
}

it('scores the API.md example as an overridden tinggi for a guest', function () {
    $res = $this->postJson('/api/v1/assessments', apiExampleBody())->assertCreated();

    expect($res->json('data.total_score'))->toEqual(35.0)
        ->and($res->json('data.risk_level'))->toBe('tinggi')
        ->and($res->json('data.is_overridden'))->toBeTrue()
        ->and($res->json('data.message'))->toBe('Sebaiknya jangan bertransaksi. Ada beberapa tanda bahaya.')
        ->and(array_column($res->json('data.reasons'), 'code'))->toBe(['I4', 'I6'])
        ->and($res->json('data.recommended_modules'))->toBe([])
        ->and($res->json('data.platform.name'))->toBe('Media sosial')
        ->and($res->json('data'))->not->toHaveKey('store_name');
    expect($res->json('data.answers.3'))->toMatchArray(['code' => 'I4', 'option' => 'Transfer ke rekening pribadi', 'weight' => 0.25, 'risk_value' => 100, 'weighted_score' => 25]);

    $a = Assessment::first();
    expect($a->user_id)->toBeNull()->and($a->answers()->count())->toBe(6);
});

it('links the assessment to a signed-in user and lists it in their history only', function () {
    $rina = User::factory()->create();
    $other = User::factory()->create();
    $uuid = $this->actingAs($rina, 'sanctum')->postJson('/api/v1/assessments', apiExampleBody())->assertCreated()->json('data.uuid');

    $mine = $this->actingAs($rina, 'sanctum')->getJson('/api/v1/me/assessments')->assertOk();
    expect($mine->json('data.0.uuid'))->toBe($uuid)->and($mine->json('data.0.store_name'))->toBe('Gadget Murah Official');
    expect($this->actingAs($other, 'sanctum')->getJson('/api/v1/me/assessments')->json('data'))->toBe([]);
});

it('rejects answers that do not match the active indicators', function (Closure $answers) {
    $this->postJson('/api/v1/assessments', apiExampleBody(['answers' => $answers()]))
        ->assertUnprocessable()
        ->assertJsonPath('errors.answers.0', 'Jawab semua pertanyaan dengan pilihan yang tersedia.');
    expect(Assessment::count())->toBe(0);
})->with([
    'missing indicator' => fn () => fn () => array_slice(apiExampleBody()['answers'], 0, 5),
    'duplicate indicator' => fn () => fn () => [...array_slice(apiExampleBody()['answers'], 0, 5), opt('I5', 'Wajar')],
    'option of another indicator' => fn () => fn () => [...array_slice(apiExampleBody()['answers'], 0, 5), ['risk_indicator_id' => RiskIndicator::where('code', 'I6')->value('id'), 'indicator_option_id' => opt('I5', 'Wajar')['indicator_option_id']]],
    'soft-deleted option' => fn () => function () {
        $answers = apiExampleBody()['answers'];
        IndicatorOption::find($answers[5]['indicator_option_id'])->delete();

        return $answers;
    },
    'inactive indicator answered' => fn () => function () {
        $answers = apiExampleBody()['answers'];
        RiskIndicator::where('code', 'I6')->update(['is_active' => false, 'weight' => 0]);
        RiskIndicator::where('code', 'I5')->update(['weight' => 0.25]);

        return $answers;
    },
]);

it('blocks scoring while weights do not sum to 1 but keeps old results readable', function () {
    $uuid = $this->postJson('/api/v1/assessments', apiExampleBody())->json('data.uuid');
    RiskIndicator::where('code', 'I6')->update(['weight' => 0.11]);

    $this->postJson('/api/v1/assessments', apiExampleBody())
        ->assertUnprocessable()
        ->assertJsonPath('code', 'WEIGHTS_SUM_INVALID');
    $this->getJson("/api/v1/assessments/{$uuid}")->assertOk()->assertJsonPath('data.total_score', 35);
});

it('opens a result by uuid without the store name, never by numeric id', function () {
    $uuid = $this->postJson('/api/v1/assessments', apiExampleBody())->json('data.uuid');
    $this->getJson("/api/v1/assessments/{$uuid}")->assertOk()->assertJsonMissingPath('data.store_name');
    $this->getJson('/api/v1/assessments/1')->assertNotFound()->assertJsonPath('code', 'NOT_FOUND');
});

it('rate limits assessments to 30 per minute per IP', function () {
    foreach (range(1, 30) as $i) {
        $this->postJson('/api/v1/assessments', apiExampleBody())->assertCreated();
    }
    $this->postJson('/api/v1/assessments', apiExampleBody())->assertStatus(429);
});

it('gives a reopened result the same reason as the scoring rule when one flag is tagged twice', function () {
    RiskIndicator::where('code', 'I3')->first()->options()->where('label', 'Bervariasi dan ada foto asli')->update(['red_flag_key' => 'personal_account']);
    $body = apiExampleBody();
    $body['answers'][5] = opt('I6', 'Tidak ada'); // flags now: I3 + I4, both personal_account; score 25

    $res = $this->postJson('/api/v1/assessments', $body)->assertCreated();
    expect($res->json('data.risk_level'))->toBe('sedang')
        ->and($res->json('data.override_reason'))->toBe('Penjual meminta transfer ke rekening pribadi, jadi risikonya minimal Sedang.');
});
