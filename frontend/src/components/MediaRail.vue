<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { ChevronLeft, ChevronRight } from 'lucide-vue-next'

// Horizontal "episode" row (UI Sinematik Edukasi). Snap scrolling, prev/next buttons, arrow keys move between cards.
// The items stay a plain <ul> list, so screen readers read them as a list.
defineProps({ title: { type: String, required: true } })

const list = ref(null)
const atStart = ref(true)
const atEnd = ref(false)
const overflows = ref(false) // buttons only when the row is wider than the screen

function update() {
  const el = list.value
  if (!el) return
  overflows.value = el.scrollWidth > el.clientWidth + 4
  atStart.value = el.scrollLeft <= 4
  atEnd.value = el.scrollLeft + el.clientWidth >= el.scrollWidth - 4
}
const page = (dir) => list.value?.scrollBy({ left: dir * Math.round(list.value.clientWidth * 0.9), behavior: 'smooth' })

function onKey(e) {
  if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return
  const links = [...list.value.querySelectorAll('a, [tabindex="0"]')]
  const i = links.indexOf(document.activeElement)
  if (i < 0) return
  const next = links[i + (e.key === 'ArrowRight' ? 1 : -1)]
  if (next) {
    e.preventDefault()
    next.focus()
    next.scrollIntoView?.({ block: 'nearest', inline: 'nearest', behavior: 'smooth' })
  }
}

let resizeObserver
onMounted(() => {
  update()
  window.addEventListener('resize', update)
  // cards can arrive or change width after mount (data, fonts): re-check the overflow when the row resizes
  if (typeof ResizeObserver !== 'undefined') {
    resizeObserver = new ResizeObserver(update)
    resizeObserver.observe(list.value)
  }
})
onBeforeUnmount(() => {
  window.removeEventListener('resize', update)
  resizeObserver?.disconnect()
})
</script>

<template>
  <section data-rail class="relative" :aria-label="title">
    <div class="rail-inset mb-3 flex items-end justify-between gap-3 px-4 md:px-6">
      <h2 class="text-lg font-bold md:text-xl">{{ title }}</h2>
      <div v-if="overflows" class="hidden gap-1 md:flex">
        <button data-prev type="button" class="inline-flex size-9 items-center justify-center rounded-full border border-border bg-surface/60 text-text transition-opacity hover:border-primary/50 aria-disabled:opacity-30" :aria-disabled="atStart ? 'true' : undefined" aria-label="Geser ke kiri" @click="page(-1)">
          <ChevronLeft :size="18" aria-hidden="true" />
        </button>
        <button data-next type="button" class="inline-flex size-9 items-center justify-center rounded-full border border-border bg-surface/60 text-text transition-opacity hover:border-primary/50 aria-disabled:opacity-30" :aria-disabled="atEnd ? 'true' : undefined" aria-label="Geser ke kanan" @click="page(1)">
          <ChevronRight :size="18" aria-hidden="true" />
        </button>
      </div>
    </div>
    <ul
      ref="list"
      class="rail rail-inset flex snap-x snap-mandatory gap-3 overflow-x-auto scroll-smooth px-4 pb-6 pt-2 md:gap-4 md:px-6"
      @scroll.passive="update"
      @keydown="onKey"
    >
      <slot />
    </ul>
  </section>
</template>

<style scoped>
.rail { scrollbar-width: none; scroll-padding-inline: 1rem; }
.rail::-webkit-scrollbar { display: none; }
/* lg: start where the page's 1120px container starts (its lg:px-8 included); 50% is half the full-width section */
@media (min-width: 1024px) {
  .rail-inset { padding-inline: max(2rem, calc(50% - 560px + 2rem)); }
  .rail { scroll-padding-inline: max(2rem, calc(50% - 560px + 2rem)); }
}
</style>
