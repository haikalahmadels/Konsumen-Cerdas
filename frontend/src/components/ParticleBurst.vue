<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { useReducedMotion } from '@/composables/useReducedMotion'

// A short burst of mint/amber sparks (low-risk result). Decorative; nothing is drawn under reduced motion.
const props = defineProps({ delay: { type: Number, default: 0 } })
const reduced = useReducedMotion().value
const canvas = ref(null)
let frame = 0
let timer = 0

onMounted(() => {
  if (reduced) return
  const ctx = canvas.value?.getContext?.('2d')
  if (!ctx) return
  timer = setTimeout(() => {
    const el = canvas.value
    const dpr = Math.min(window.devicePixelRatio || 1, 2)
    const w = (el.width = el.clientWidth * dpr)
    const h = (el.height = el.clientHeight * dpr)
    const colors = ['#5CC4B0', '#8FE3D2', '#F2A93B', '#D8FFF6']
    const sparks = Array.from({ length: 42 }, () => {
      const a = Math.random() * Math.PI * 2
      const v = (2 + Math.random() * 5) * dpr
      return { x: w / 2, y: h * 0.45, vx: Math.cos(a) * v, vy: Math.sin(a) * v - 2 * dpr, r: (1.5 + Math.random() * 2.5) * dpr, c: colors[(Math.random() * 4) | 0] }
    })
    const t0 = performance.now()
    const draw = (t) => {
      const p = (t - t0) / 900
      ctx.clearRect(0, 0, w, h)
      if (p >= 1) return
      for (const s of sparks) {
        s.x += s.vx
        s.y += s.vy
        s.vy += 0.12 * dpr // gravity
        ctx.globalAlpha = 1 - p
        ctx.fillStyle = s.c
        ctx.beginPath()
        ctx.arc(s.x, s.y, s.r, 0, Math.PI * 2)
        ctx.fill()
      }
      frame = requestAnimationFrame(draw)
    }
    frame = requestAnimationFrame(draw)
  }, props.delay)
})
onBeforeUnmount(() => {
  clearTimeout(timer)
  cancelAnimationFrame(frame)
})
</script>

<template>
  <div data-burst aria-hidden="true" class="pointer-events-none absolute inset-0">
    <canvas v-if="!reduced" ref="canvas" class="h-full w-full" />
  </div>
</template>
