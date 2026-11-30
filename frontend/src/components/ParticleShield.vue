<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { useReducedMotion } from '@/composables/useReducedMotion'
import { deps } from '@/design/particleShield'

// Home hero backdrop: Three.js particles (lazy) or, without WebGL / with reduced motion, a static shield.
// Fixed to the viewport while the hero (its parent) scrolls: particles gather into the shield over the first 40% of
// the hero, then fade out and stop rendering. Scroll is handled outside Vue's reactivity (direct DOM writes, one
// rAF per frame) so scrolling never re-renders the page.
const root = ref(null)
const canvas = ref(null)
const live = ref(false)
let scene = null
let disposed = false
let frame = 0
let running = true

function applyScroll() {
  frame = 0
  const el = root.value
  if (!el) return
  const height = el.parentElement?.offsetHeight || window.innerHeight || 1
  const y = window.scrollY
  const fade = Math.max(0, Math.min(1, 1 - (y - height * 0.6) / (height * 0.5)))
  el.style.opacity = String(fade)
  el.style.visibility = fade > 0 ? 'visible' : 'hidden'
  scene?.setProgress(Math.min(1, y / (height * 0.4)))
  const on = fade > 0 && !document.hidden
  if (on !== running) {
    running = on
    scene?.setRunning?.(on)
  }
}
const onScroll = () => {
  if (!frame) frame = requestAnimationFrame(applyScroll)
}

onMounted(async () => {
  window.addEventListener('scroll', onScroll, { passive: true })
  document.addEventListener('visibilitychange', onScroll)
  if (useReducedMotion().value || !deps.hasWebGL()) return
  live.value = true
  try {
    const s = await deps.createShield(canvas.value, { count: window.innerWidth < 768 ? 1000 : 2200 })
    if (disposed) return s.dispose()
    scene = s
    applyScroll()
  } catch {
    live.value = false // context lost or GPU blocked: keep the page usable with the static shield
  }
})

onBeforeUnmount(() => {
  disposed = true
  cancelAnimationFrame(frame)
  window.removeEventListener('scroll', onScroll)
  document.removeEventListener('visibilitychange', onScroll)
  scene?.dispose()
  scene = null
})
</script>

<template>
  <div ref="root" aria-hidden="true" class="pointer-events-none fixed inset-0 will-change-[opacity]">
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
