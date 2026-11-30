<script setup>
import { Star, UserRound } from 'lucide-vue-next'

// Neutral card: nothing about it hints at the answer before the user decides.
defineProps({ review: { type: Object, required: true } })
</script>

<template>
  <article
    data-review-card
    class="review-card flex flex-col gap-3 rounded-lg border bg-surface/80 p-5 shadow-card backdrop-blur-sm"
    :class="review.result ? (review.result.is_correct ? 'is-correct border-risk-low-shape' : 'is-wrong border-risk-high-shape') : 'border-border'"
  >
    <div class="flex items-center gap-3">
      <span class="grid size-10 shrink-0 place-items-center rounded-full bg-surface-muted text-text-muted" aria-hidden="true">
        <UserRound :size="20" />
      </span>
      <div class="min-w-0">
        <p class="font-semibold">{{ review.reviewer_name }}</p>
        <p v-if="review.posted_label" class="text-sm text-text-muted">{{ review.posted_label }}</p>
      </div>
    </div>
    <p class="text-sm text-text-muted">
      Produk: <span class="font-semibold text-text">{{ review.product_name }}</span>
    </p>
    <p class="flex items-center gap-0.5" :aria-label="`${review.rating} dari 5 bintang`" role="img">
      <Star
        v-for="n in 5"
        :key="n"
        :size="18"
        aria-hidden="true"
        :class="n <= review.rating ? 'fill-[var(--risk-mid-shape)] text-[var(--risk-mid-shape)]' : 'text-border'"
      />
      <span class="ml-2 text-sm text-text-muted" aria-hidden="true">{{ review.rating }} dari 5</span>
    </p>
    <blockquote class="text-base leading-relaxed">{{ review.review_text }}</blockquote>
  </article>
</template>

<style scoped>
/* dealt in like a card on each new review; glow when right, short shake when wrong */
.review-card { animation: deal 520ms var(--ease-enter) both; }
.is-correct { animation: glow 900ms ease-out; box-shadow: 0 0 0 4px color-mix(in srgb, var(--risk-low-shape) 22%, transparent), 0 18px 40px -20px var(--risk-low-shape); }
.is-wrong { animation: shake 420ms ease-in-out; }
@keyframes deal { from { opacity: 0; transform: translateY(18px) rotate(-1.5deg) scale(.97); } }
@keyframes glow { from { box-shadow: 0 0 0 0 color-mix(in srgb, var(--risk-low-shape) 60%, transparent); } }
@keyframes shake { 20%, 60% { transform: translateX(-6px); } 40%, 80% { transform: translateX(6px); } }
</style>
