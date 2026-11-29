<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue'

// Thin reading-progress bar for long pages (route meta.progress). Decorative: the page itself shows progress in text.
const ratio = ref(0)
let frame = 0
function measure() {
  frame = 0
  const max = document.documentElement.scrollHeight - window.innerHeight
  ratio.value = max > 0 ? Math.min(1, window.scrollY / max) : 0
}
const onScroll = () => {
  if (!frame) frame = requestAnimationFrame(measure)
}
onMounted(() => {
  measure()
  window.addEventListener('scroll', onScroll, { passive: true })
})
onBeforeUnmount(() => {
  window.removeEventListener('scroll', onScroll)
  cancelAnimationFrame(frame)
})
</script>

<template>
  <div data-scroll-progress aria-hidden="true" class="pointer-events-none fixed inset-x-0 top-0 z-50 h-[3px] md:top-16">
    <div class="h-full origin-left bg-gradient-to-r from-primary to-accent shadow-[0_0_12px_var(--primary)]" :style="{ transform: `scaleX(${ratio})` }" />
  </div>
</template>
