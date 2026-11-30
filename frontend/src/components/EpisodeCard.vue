<script setup>
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { CircleCheck, Clock, Lock, Play } from 'lucide-vue-next'
import { poster } from '@/design/posters'

// Poster card inside a MediaRail. Grows and reveals its summary on hover or keyboard focus; on touch screens
// the summary is always shown, so nothing depends on hover (UI Sinematik spec).
const props = defineProps({
  title: { type: String, required: true },
  kicker: { type: String, default: '' },
  summary: { type: String, default: '' },
  meta: { type: String, default: '' },
  posterKey: { type: String, required: true },
  to: { type: String, default: '' },
  done: { type: Boolean, default: false },
  locked: { type: Boolean, default: false },
})

const p = computed(() => poster(props.posterKey))
const isTouch = !window.matchMedia?.('(hover: hover) and (pointer: fine)').matches
</script>

<template>
  <li data-episode class="episode group relative w-[72vw] shrink-0 snap-start sm:w-[280px] lg:w-[300px]" :class="isTouch ? 'is-touch' : ''">
    <component
      :is="to && !locked ? RouterLink : 'div'"
      :to="to && !locked ? to : undefined"
      class="card relative flex aspect-[16/10] flex-col justify-end overflow-hidden rounded-2xl border border-white/10 p-4 text-white outline-offset-4"
      :style="{ background: `radial-gradient(120% 90% at 85% 10%, ${p.from}, ${p.to})` }"
    >
      <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/70 via-black/10 to-transparent" aria-hidden="true" />
      <component :is="p.icon" :size="96" class="absolute -right-4 -top-3 opacity-15 transition-transform duration-500 group-hover:scale-110 group-hover:-rotate-6" aria-hidden="true" />
      <span v-if="kicker" class="absolute left-3 top-3 rounded-md bg-black/35 px-2 py-1 text-[10.5px] font-extrabold uppercase tracking-wider backdrop-blur">{{ kicker }}</span>
      <span v-if="done" class="absolute right-3 top-3 inline-flex items-center gap-1 rounded-md bg-black/35 px-2 py-1 text-[11px] font-bold text-[#8FE3B0] backdrop-blur"><CircleCheck :size="13" aria-hidden="true" />Selesai</span>
      <span v-else-if="locked" class="absolute right-3 top-3 inline-flex items-center gap-1 rounded-md bg-black/35 px-2 py-1 text-[11px] font-bold backdrop-blur"><Lock :size="13" aria-hidden="true" />Terkunci</span>
      <div class="relative">
        <h3 class="text-base font-bold leading-snug drop-shadow md:text-lg">{{ title }}</h3>
        <div class="details grid transition-[grid-template-rows,opacity] duration-[var(--dur-enter)] ease-[var(--ease-enter)]">
          <div class="overflow-hidden">
            <p v-if="summary" class="mt-1 line-clamp-2 text-[12.5px] text-white/80">{{ summary }}</p>
            <p class="mt-2 flex items-center gap-3 text-[12px] font-semibold text-white/90">
              <span v-if="meta" class="inline-flex items-center gap-1"><Clock :size="13" aria-hidden="true" />{{ meta }}</span>
              <span v-if="to && !locked" class="inline-flex items-center gap-1 text-[#8FE3D2]"><Play :size="13" aria-hidden="true" />Buka</span>
            </p>
          </div>
        </div>
      </div>
    </component>
  </li>
</template>

<style scoped>
.card { transition: transform 450ms var(--ease-enter), box-shadow 450ms var(--ease-enter), border-color 450ms; }
.card > * { z-index: 1; }
.details { grid-template-rows: 0fr; opacity: 0; }
.is-touch .details, .episode:focus-within .details { grid-template-rows: 1fr; opacity: 1; }
@media (hover: hover) and (pointer: fine) {
  .episode:hover .card, .episode:focus-within .card { transform: scale(1.06); box-shadow: 0 24px 50px -18px rgb(0 0 0 / .85), 0 0 0 1px rgb(143 211 197 / .35); }
  .episode:hover .details { grid-template-rows: 1fr; opacity: 1; }
}
@media (prefers-reduced-motion: reduce) {
  .details { grid-template-rows: 1fr; opacity: 1; }
}
</style>
