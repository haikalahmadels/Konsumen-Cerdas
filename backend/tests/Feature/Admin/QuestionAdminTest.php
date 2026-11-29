<?php

use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\User;
use Database\Seeders\QuestionSeeder;

beforeEach(function () {
    $this->seed(QuestionSeeder::class);
    $this->admin = User::factory()->admin()->create();
});

function questionBody(array $overrides = []): array
{
    return array_merge([
        'competency' => 'ulasan_palsu',
        'case_content' => 'Toko A punya 120 ulasan bintang 5 di tanggal yang sama.',
        'question_text' => 'Apa kesimpulan paling tepat?',
        'explanation' => 'Banyak ulasan di waktu berdekatan adalah ciri ulasan yang dibeli.',
        'is_active' => true,
        'options' => [
            ['label' => 'A', 'option_text' => 'Toko sangat populer', 'is_correct' => false],
            ['label' => 'B', 'option_text' => 'Ulasan kemungkinan tidak asli', 'is_correct' => true],
            ['label' => 'C', 'option_text' => 'Produk pasti berkualitas', 'is_correct' => false],
            ['label' => 'D', 'option_text' => 'Tidak ada yang mencurigakan', 'is_correct' => false],
        ],
    ], $overrides);
}

it('forbids regular users', function () {
    $this->actingAs(User::factory()->create(), 'sanctum')->getJson('/api/v1/admin/questions')->assertForbidden();
});

it('lists questions with options, paginated and searchable', function () {
    $res = $this->actingAs($this->admin, 'sanctum')->getJson('/api/v1/admin/questions?search=Earbuds')->assertOk();
    expect($res->json('meta.total'))->toBe(1)->and($res->json('data.0.options'))->toHaveCount(4)
        ->and($res->json('data.0.options.0'))->toHaveKey('is_correct');
});

it('creates a valid question', function () {
    $id = $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/admin/questions', questionBody())->assertCreated()->json('data.id');
    expect(Question::find($id)->options()->where('is_correct', true)->value('label'))->toBe('B');
});

it('validates the four options', function (string $case, string $message) {
    $o = questionBody()['options'];
    match ($case) {
        'three' => array_pop($o),
        'repeat' => $o[1]['label'] = 'A',
        'two' => $o[0]['is_correct'] = true,
        'none' => $o[1]['is_correct'] = false,
    };
    $this->actingAs($this->admin, 'sanctum')
        ->postJson('/api/v1/admin/questions', questionBody(['options' => $o]))
        ->assertUnprocessable()
        ->assertJsonPath('errors.options.0', $message);
})->with([
    'three options' => ['three', 'Soal harus punya tepat 4 pilihan A–D.'],
    'repeated label' => ['repeat', 'Soal harus punya tepat 4 pilihan A–D.'],
    'two correct' => ['two', 'Tandai tepat satu jawaban benar.'],
    'none correct' => ['none', 'Tandai tepat satu jawaban benar.'],
]);

it('edits options in place so old answers keep their option ids', function () {
    $q = Question::first();
    $ids = $q->options()->pluck('id', 'label')->all();
    $this->actingAs($this->admin, 'sanctum')->putJson("/api/v1/admin/questions/{$q->id}", questionBody())->assertOk();
    expect(QuestionOption::where('question_id', $q->id)->pluck('id', 'label')->all())->toBe($ids);
    expect(QuestionOption::find($ids['B'])->option_text)->toBe('Ulasan kemungkinan tidak asli');
});

it('soft-deletes a question', function () {
    $q = Question::first();
    $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/v1/admin/questions/{$q->id}")->assertNoContent();
    expect(Question::withTrashed()->find($q->id)->trashed())->toBeTrue()->and(Question::active()->count())->toBe(17);
});

it('locks the meaning of a question once participants answered it', function () {
    $q = Question::with('options')->first();
    $user = User::factory()->create();
    $attempt = \App\Models\TestAttempt::create(['user_id' => $user->id, 'type' => 'pre', 'question_order' => [], 'started_at' => now(), 'submitted_at' => now(), 'score' => 0]);
    $attempt->answers()->create(['question_id' => $q->id, 'question_option_id' => $q->options[0]->id, 'is_correct' => $q->options[0]->is_correct]);
    $before = $q->options->map->only(['id', 'option_text', 'is_correct'])->all();

    $this->actingAs($this->admin, 'sanctum')->putJson("/api/v1/admin/questions/{$q->id}", questionBody())
        ->assertStatus(409)->assertJsonPath('code', 'QUESTION_IN_USE');
    expect(QuestionOption::where('question_id', $q->id)->orderBy('label')->get()->map->only(['id', 'option_text', 'is_correct'])->all())->toBe($before);

    // deactivating stays allowed so admins can retire it and add a new question instead
    $current = $q->fresh('options');
    $this->actingAs($this->admin, 'sanctum')->putJson("/api/v1/admin/questions/{$q->id}", [
        'competency' => $current->competency, 'case_content' => $current->case_content, 'question_text' => $current->question_text,
        'explanation' => $current->explanation, 'is_active' => false,
        'options' => $current->options->map(fn ($o) => ['label' => $o->label, 'option_text' => $o->option_text, 'is_correct' => $o->is_correct])->all(),
    ])->assertOk();
    expect($q->fresh()->is_active)->toBeFalse();
});

it('reseeding never rewrites questions that participants already answered', function () {
    $q = Question::with('options')->first();
    $user = User::factory()->create();
    $attempt = \App\Models\TestAttempt::create(['user_id' => $user->id, 'type' => 'pre', 'question_order' => [], 'started_at' => now(), 'submitted_at' => now(), 'score' => 0]);
    $attempt->answers()->create(['question_id' => $q->id, 'question_option_id' => $q->options[0]->id, 'is_correct' => false]);
    QuestionOption::whereKey($q->options[0]->id)->update(['option_text' => 'Diubah admin']);
    $q->update(['is_active' => false]);

    $this->seed(QuestionSeeder::class);
    expect(QuestionOption::find($q->options[0]->id)->option_text)->toBe('Diubah admin')
        ->and($q->fresh()->is_active)->toBeFalse();
});
