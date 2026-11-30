<script setup>
import { onBeforeUnmount, ref } from 'vue'
import { useRouter } from 'vue-router'

// Thin top bar while a page is still loading (lazy route chunk). Waits 150ms so fast navigations never flash it.
const router = useRouter()
const busy = ref(false)
let timer = 0
const stop = () => {
  clearTimeout(timer)
  busy.value = false
}
const offStart = router.beforeEach(() => {
  clearTimeout(timer)
  timer = setTimeout(() => (busy.value = true), 150)
})
const offEnd = router.afterEach(stop)
const offError = router.onError(stop)
onBeforeUnmount(() => {
  stop()
  offStart()
  offEnd()
  offError()
})
</script>

<template>
  <div v-if="busy" data-route-progress role="progressbar" aria-label="Memuat halaman" class="pointer-events-none fixed inset-x-0 top-0 z-50 h-[3px] overflow-hidden">
    <div class="kc-route-bar h-full w-1/3 bg-gradient-to-r from-primary to-accent shadow-[0_0_12px_var(--primary)]" />
  </div>
</template>

<style scoped>
.kc-route-bar { animation: kc-route 1.1s ease-in-out infinite; }
@keyframes kc-route { from { transform: translateX(-100%); } to { transform: translateX(300%); } }
@media (prefers-reduced-motion: reduce) { .kc-route-bar { animation: none; width: 100%; opacity: .6; } }
</style>
