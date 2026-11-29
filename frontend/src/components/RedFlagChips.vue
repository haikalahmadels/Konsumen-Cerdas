<script setup>
import { Flag } from 'lucide-vue-next'

// shortcut: red flags are listed as labelled chips, not highlighted inside the review text — the ERD stores tags
// only; in-text highlighting needs character ranges per case, add them to review_cases if the team wants it.
defineProps({ flags: { type: Array, required: true } }) // { tag, label }[]
</script>

<template>
  <ul class="flex flex-wrap gap-2" aria-label="Red flag">
    <li
      v-for="f in flags"
      :key="f.tag"
      class="inline-flex items-center gap-1.5 rounded-full bg-surface-muted px-3 py-1 text-sm font-semibold"
    >
      <Flag :size="14" class="shrink-0 text-risk-high" aria-hidden="true" />{{ f.label }}
    </li>
  </ul>
</template>
