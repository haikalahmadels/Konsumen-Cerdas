<script setup>
import { computed } from 'vue'

// Horizontal labelled bars in plain HTML: label and value are text (text tokens), the bar only adds length.
// Marks follow dataviz: <= 24px thick, 4px rounded data-end, square at the baseline.
const props = defineProps({
  items: { type: Array, required: true }, // { label, value, display?, color? }[]
  max: { type: Number, default: null }, // scale; defaults to the largest value
  color: { type: String, required: true },
})

const scale = computed(() => props.max ?? Math.max(...props.items.map((i) => i.value), 0))
const fmt = (n) => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(n)
const width = (v) => (scale.value > 0 ? Math.round((v / scale.value) * 1000) / 10 : 0)
</script>

<template>
  <ul class="flex flex-col gap-3">
    <li v-for="item in items" :key="item.label" class="flex flex-col gap-1">
      <div class="flex items-baseline justify-between gap-3 text-sm">
        <span class="flex items-center gap-2 font-semibold"><slot name="label" :item="item">{{ item.label }}</slot></span>
        <span class="shrink-0 tabular-nums text-text-muted">{{ item.display ?? fmt(item.value) }}</span>
      </div>
      <div class="h-3 w-full rounded-r-[4px] bg-surface-muted" aria-hidden="true">
        <div data-bar class="h-full rounded-r-[4px]" :style="{ width: `${width(item.value)}%`, background: item.color ?? color }" />
      </div>
    </li>
  </ul>
</template>
