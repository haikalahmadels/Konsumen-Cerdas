<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useReducedMotion } from '@/composables/useReducedMotion'
import { deps } from '@/design/particleShield'

// Home hero backdrop: Three.js particles (lazy) or, without WebGL / with reduced motion, a static shield.
// fixed: stays on screen while the hero scrolls; `fade` (1 → 0) hides it and pauses rendering when it is gone
const props = defineProps({ progress: { type: Number, default: 0 }, fade: { type: Number, default: 1 } })

const canvas = ref(null)
const root = ref(null)
const live = ref(false)
let scene = null
let disposed = false
let io = null

const onVisibility = () => scene?.setRunning?.(!document.hidden)

onMounted(async () => {
  if (useReducedMotion().value || !deps.hasWebGL()) return
  live.value = true
  try {
    const s = await deps.createShield(canvas.value, { count: window.innerWidth < 768 ? 1200 : 3200 })
    if (disposed) return s.dispose()
    scene = s
    scene.setProgress(props.progress)
    document.addEventListener('visibilitychange', onVisibility)
    if (typeof IntersectionObserver !== 'undefined') {
      io = new IntersectionObserver(([e]) => scene?.setRunning?.(e.isIntersecting && !document.hidden))
      io.observe(root.value)
    }
  } catch {
    live.value = false // context lost or GPU blocked: keep the page usable with the static shield
  }
})

watch(
  () => props.progress,
  (p) => scene?.setProgress(p),
)
watch(
  () => props.fade > 0,
  (on) => scene?.setRunning?.(on && !document.hidden),
)

onBeforeUnmount(() => {
  disposed = true
  io?.disconnect()
  document.removeEventListener('visibilitychange', onVisibility)
  scene?.dispose()
  scene = null
})
</script>

<template>
  <div ref="root" aria-hidden="true" class="pointer-events-none fixed inset-0" :style="{ opacity: fade, visibility: fade > 0 ? 'visible' : 'hidden' }">
    <canvas v-show="live" ref="canvas" class="h-full w-full" />
    <svg v-if="!live" data-static-shield viewBox="0 0 200 200" class="absolute right-[6%] top-1/2 hidden h-[62%] -translate-y-1/2 opacity-70 md:block">
      <defs>
        <linearGradient id="shield-g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#5CC4B0" /><stop offset="1" stop-color="#F2A93B" /></linearGradient>
        <pattern id="shield-dots" width="6" height="6" patternUnits="userSpaceOnUse"><circle cx="3" cy="3" r="1.3" fill="url(#shield-g)" /></pattern>
      </defs>
      <path d="M100 12 L172 40 Q170 140 100 190 Q30 140 28 40 Z" fill="url(#shield-dots)" />
      <path d="M66 100 L92 126 L138 76" fill="none" style="stroke: var(--bg)" stroke-width="18" stroke-linecap="round" stroke-linejoin="round" />
    </svg>
  </div>
</template>
