<script setup>
import { CircleCheck, TriangleAlert } from 'lucide-vue-next'

defineProps({
  variant: { type: String, default: 'warning' }, // warning | positive
  title: { type: String, required: true },
  text: { type: String, default: '' },
})
</script>

<template>
  <div :data-variant="variant" class="flex gap-3 rounded-md bg-surface p-3 shadow-card dark:border dark:border-border">
    <span
      class="mt-0.5 inline-flex size-7 shrink-0 items-center justify-center rounded-sm"
      :class="variant === 'warning' ? 'bg-risk-high-bg text-risk-high' : 'bg-risk-low-bg text-risk-low'"
    >
      <component :is="variant === 'warning' ? TriangleAlert : CircleCheck" :size="16" aria-hidden="true" />
    </span>
    <div class="text-sm">
      <p class="font-bold">{{ title }}</p>
      <p v-if="text" class="text-text-muted">{{ text }}</p>
    </div>
  </div>
</template>
