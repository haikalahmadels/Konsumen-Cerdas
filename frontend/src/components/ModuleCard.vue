<script setup>
import { BookOpen, CircleCheck, Clock } from 'lucide-vue-next'
import { RouterLink } from 'vue-router'

defineProps({
  title: { type: String, required: true },
  category: { type: String, required: true }, // hak_konsumen | toko_berisiko | ulasan_palsu | cara_komplain
  summary: { type: String, default: '' },
  readingMinutes: { type: Number, default: 5 },
  completed: { type: Boolean, default: false },
  to: { type: String, required: true },
})

const CATEGORY = {
  hak_konsumen: 'Hak Konsumen',
  toko_berisiko: 'Toko Berisiko',
  ulasan_palsu: 'Ulasan Palsu',
  cara_komplain: 'Cara Komplain',
}
</script>

<template>
  <RouterLink
    :to="to"
    class="flex flex-col gap-2 rounded-lg bg-surface p-4 shadow-card transition-transform duration-[var(--dur-base)] hover:-translate-y-0.5 dark:border dark:border-border"
  >
    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary">
      <BookOpen :size="14" aria-hidden="true" />{{ CATEGORY[category] ?? category }}
    </span>
    <h3 class="text-[17px] font-bold leading-6">{{ title }}</h3>
    <p v-if="summary" class="text-sm text-text-muted">{{ summary }}</p>
    <div class="mt-auto flex items-center justify-between pt-2 text-xs font-semibold text-text-muted">
      <span class="inline-flex items-center gap-1"><Clock :size="14" aria-hidden="true" />{{ readingMinutes }} menit</span>
      <span v-if="completed" class="inline-flex items-center gap-1 text-risk-low"><CircleCheck :size="14" aria-hidden="true" />Selesai</span>
    </div>
  </RouterLink>
</template>
