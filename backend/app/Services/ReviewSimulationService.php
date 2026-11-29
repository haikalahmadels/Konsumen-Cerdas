<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\EduModule;
use App\Models\ReviewAttempt;
use App\Models\ReviewAttemptItem;
use App\Models\ReviewCase;
use App\Models\User;
use App\Support\RedFlags;
use Illuminate\Support\Facades\DB;

// F5: sessions of 5 fake + 5 real reviews (a purely random 10 could be mostly fake and reward guessing the majority).
class ReviewSimulationService
{
    public const PER_KIND = 5;

    private const MAX_MODULES = 2;

    public function start(?User $user): ReviewAttempt
    {
        $pick = fn (bool $fake) => ReviewCase::active()->where('is_fake', $fake)->inRandomOrder()->limit(self::PER_KIND)->get();
        [$fake, $real] = [$pick(true), $pick(false)];
        if ($fake->count() < self::PER_KIND || $real->count() < self::PER_KIND) {
            throw new ApiException('Bank ulasan belum cukup. Coba lagi nanti.', 'SIMULATION_UNAVAILABLE', 503);
        }

        return DB::transaction(function () use ($user, $fake, $real) {
            $attempt = ReviewAttempt::create(['user_id' => $user?->id, 'total_items' => self::PER_KIND * 2, 'started_at' => now()]);
            $attempt->items()->createMany($fake->merge($real)->shuffle()->values()
                ->map(fn ($c, $i) => ['review_case_id' => $c->id, 'position' => $i + 1])->all());

            return $attempt->load('items.reviewCase');
        });
    }

    public function answer(ReviewAttempt $attempt, int $position, bool $answerIsFake): array
    {
        return DB::transaction(function () use ($attempt, $position, $answerIsFake) {
            // the row lock serialises double clicks: the second request sees the stored answer and gets 409
            $attempt = ReviewAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            $item = $attempt->items()->where('position', $position)->with('reviewCase')->firstOrFail();
            if ($item->answer_is_fake !== null) {
                throw new ApiException('Ulasan ini sudah dijawab.', 'ITEM_ALREADY_ANSWERED', 409);
            }

            $correct = $answerIsFake === $item->reviewCase->is_fake;
            $item->update(['answer_is_fake' => $answerIsFake, 'is_correct' => $correct]);
            if ($correct) {
                $attempt->increment('correct_count');
            }
            $answered = $attempt->items()->whereNotNull('answer_is_fake')->count();
            if ($answered === $attempt->total_items) {
                $attempt->update(['finished_at' => now()]);
            }

            return [
                'position' => $position,
                'is_correct' => $correct,
                ...$this->key($item->reviewCase),
                'answered_count' => $answered,
                'correct_count' => $attempt->correct_count,
                'is_finished' => $attempt->finished_at !== null,
            ];
        });
    }

    public function summary(ReviewAttempt $attempt): array
    {
        $items = $attempt->items()->with('reviewCase')->get();
        $data = [
            'uuid' => $attempt->uuid,
            'total_items' => $attempt->total_items,
            'answered_count' => $items->whereNotNull('answer_is_fake')->count(),
            'correct_count' => $attempt->correct_count,
            'is_finished' => $attempt->finished_at !== null,
            'started_at' => $attempt->started_at->toIso8601String(),
            'items' => $items->map(fn (ReviewAttemptItem $i) => [
                ...$this->publicCase($i),
                'result' => $i->answer_is_fake === null ? null : ['answer_is_fake' => $i->answer_is_fake, 'is_correct' => $i->is_correct, ...$this->key($i->reviewCase)],
            ])->all(),
        ];
        if ($attempt->finished_at) {
            $wrong = $items->where('is_correct', false);
            $data['missed_red_flags'] = $wrong->flatMap(fn ($i) => $i->reviewCase->red_flags ?? [])->countBy()
                ->sortDesc()->map(fn ($n, $tag) => ['tag' => $tag, 'label' => RedFlags::label($tag), 'missed' => $n])->values()->all();
            $data['recommended_modules'] = $this->modulesFor($wrong);
            $data['finished_at'] = $attempt->finished_at->toIso8601String();
        }

        return $data;
    }

    // Shown before answering: no key, masked fictional name, and no case id (ids could hint at the answer;
    // items are addressed by their position in the session instead).
    public function publicCase(ReviewAttemptItem $item): array
    {
        $c = $item->reviewCase;

        return [
            'position' => $item->position,
            'reviewer_name' => $c->maskedName(),
            'product_name' => $c->product_name,
            'rating' => $c->rating,
            'review_text' => $c->review_text,
            'posted_label' => $c->posted_label,
        ];
    }

    private function key(ReviewCase $c): array
    {
        return [
            'is_fake' => $c->is_fake,
            'red_flags' => collect($c->red_flags ?? [])->map(fn ($t) => ['tag' => $t, 'label' => RedFlags::label($t)])->all(),
            'explanation' => $c->explanation,
        ];
    }

    private function modulesFor($wrong): array
    {
        $ranked = $wrong->countBy(fn ($i) => (string) $i->reviewCase->edu_module_id)->forget('')->sortDesc()->keys();
        $modules = EduModule::published()->whereIn('id', $ranked)->get(['id', 'slug', 'title'])->keyBy('id');

        return $ranked->filter(fn ($id) => $modules->has($id))->take(self::MAX_MODULES)
            ->map(fn ($id) => ['slug' => $modules[$id]->slug, 'title' => $modules[$id]->title])->values()->all();
    }
}
