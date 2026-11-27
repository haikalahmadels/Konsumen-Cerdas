<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue'

const props = defineProps({
  shape: { type: String, default: 'line' }, // line | card | chart
  delay: { type: Number, default: 300 },
})
const visible = ref(props.delay <= 0)
let timer
onMounted(() => {
  if (!visible.value) timer = setTimeout(() => (visible.value = true), props.delay)
})
onBeforeUnmount(() => clearTimeout(timer))

const shapes = { line: 'h-4 w-full rounded-sm', card: 'h-28 w-full rounded-lg', chart: 'h-48 w-full rounded-lg' }
</script>

<template>
  <div aria-busy="true" aria-live="polite">
    <span class="sr-only">Memuat…</span>
    <div v-if="visible" data-skeleton class="kc-pulse bg-surface-muted" :class="shapes[shape] ?? shapes.line" />
  </div>
</template>

<style scoped>
.kc-pulse { animation: kc-pulse 1200ms ease-in-out infinite; }
@keyframes kc-pulse { 50% { opacity: .6; } }
</style>
