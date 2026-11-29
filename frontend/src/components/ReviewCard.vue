<script setup>
import { Star, UserRound } from 'lucide-vue-next'

// Neutral card: nothing about it hints at the answer before the user decides.
defineProps({ review: { type: Object, required: true } })
</script>

<template>
  <article class="flex flex-col gap-3 rounded-lg bg-surface p-5 shadow-card dark:border dark:border-border">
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
