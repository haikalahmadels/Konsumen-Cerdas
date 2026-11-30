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
    <div v-if="visible" data-skeleton class="kc-shimmer border border-border bg-surface-muted" :class="shapes[shape] ?? shapes.line" />
  </div>
</template>

<style scoped>
.kc-shimmer { position: relative; overflow: hidden; }
.kc-shimmer::after { content: ''; position: absolute; inset: 0; transform: translateX(-100%); background: linear-gradient(90deg, transparent, rgb(143 211 197 / .2), transparent); animation: kc-shimmer 1.4s ease-in-out infinite; }
@keyframes kc-shimmer { to { transform: translateX(100%); } }
</style>
