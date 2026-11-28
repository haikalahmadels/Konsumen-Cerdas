<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { useReducedMotion } from '@/composables/useReducedMotion'

// One-shot burst for "Tandai selesai" (DESIGN_SYSTEM §7.2): 12 particles, 600 ms, nothing under reduced motion.
const reduced = useReducedMotion()
const visible = ref(!reduced.value)
const pieces = Array.from({ length: 12 }, (_, i) => {
  const angle = (i / 12) * Math.PI * 2
  return {
    x: Math.round(Math.cos(angle) * (40 + (i % 3) * 14)),
    y: Math.round(Math.sin(angle) * (40 + (i % 3) * 14)) - 16,
    color: i % 2 ? 'var(--primary-soft)' : 'var(--risk-low-shape)',
  }
})
let timer
onMounted(() => {
  if (visible.value) timer = setTimeout(() => (visible.value = false), 600)
})
onBeforeUnmount(() => clearTimeout(timer))
</script>

<template>
  <span v-if="visible" aria-hidden="true" class="pointer-events-none absolute inset-0 flex items-center justify-center">
    <span
      v-for="(p, i) in pieces"
      :key="i"
      class="kc-piece absolute size-2 rounded-[2px]"
      :style="{ background: p.color, '--x': `${p.x}px`, '--y': `${p.y}px` }"
    />
  </span>
</template>

<style scoped>
.kc-piece { animation: kc-burst 600ms var(--ease-enter) forwards; }
@keyframes kc-burst {
  from { transform: translate(0, 0) scale(1); opacity: 1; }
  to { transform: translate(var(--x), var(--y)) scale(0.6) rotate(120deg); opacity: 0; }
}
</style>
