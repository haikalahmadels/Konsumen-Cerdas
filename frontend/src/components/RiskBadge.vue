<script setup>
import { computed } from 'vue'
import { RISK_META } from '@/design/risk'

const props = defineProps({ level: { type: String, required: true } })
const meta = computed(() => RISK_META[props.level])
</script>

<template>
  <span
    class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold"
    :style="{ color: `var(${meta.cssVar})`, background: `var(${meta.cssVar}-bg)` }"
  >
    <component :is="meta.icon" :size="14" aria-hidden="true" />{{ meta.label }}
  </span>
</template>
