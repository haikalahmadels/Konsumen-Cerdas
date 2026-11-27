<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useReducedMotion } from '@/composables/useReducedMotion'

/** @typedef {'greet'|'happy'|'thinking'|'caution'|'ready'|'proud'|'encourage'|'confused'} KikoMood */
const props = defineProps({
  mood: { type: String, required: true },
  size: { type: Number, default: 56 },
})

const reduced = useReducedMotion()
const idle = ref(!reduced.value)
let timer
onMounted(() => {
  if (idle.value) timer = setTimeout(() => (idle.value = false), 10000)
})
onBeforeUnmount(() => clearTimeout(timer))

const smiling = computed(() => ['happy', 'proud'].includes(props.mood))
const tilted = computed(() => ['thinking', 'confused'].includes(props.mood))
const wave = computed(() => ['greet', 'proud'].includes(props.mood))
const enterClass = computed(() => (reduced.value ? '' : `kiko-enter-${props.mood}`))
</script>

<template>
  <svg
    :width="size"
    :height="size"
    viewBox="0 0 56 56"
    aria-hidden="true"
    focusable="false"
    :data-mood="mood"
    class="kiko overflow-visible"
    :class="[idle ? 'kiko-idle' : '', enterClass, tilted ? 'kiko-tilt' : '']"
  >
    <g class="kiko-body">
      <path v-if="wave" class="kiko-wing" d="M44 30 q8 -6 6 -14" stroke="var(--primary)" stroke-width="5" fill="none" stroke-linecap="round" />
      <ellipse cx="28" cy="32" rx="20" ry="21" fill="var(--primary-soft)" />
      <path d="M12 16 L18 22 M44 16 L38 22" stroke="var(--primary)" stroke-width="4" stroke-linecap="round" />

      <!-- brows: caution looks serious but calm -->
      <path v-if="mood === 'caution'" d="M14 19 L22 21 M42 19 L34 21" stroke="var(--primary)" stroke-width="3" stroke-linecap="round" />

      <circle cx="21" cy="28" r="7" fill="var(--kiko-eye)" />
      <circle cx="35" cy="28" r="7" fill="var(--kiko-eye)" />

      <template v-if="smiling">
        <path d="M17 29 q4 -4 8 0 M31 29 q4 -4 8 0" stroke="var(--kiko-ink)" stroke-width="2.4" fill="none" stroke-linecap="round" />
      </template>
      <template v-else-if="mood === 'confused'">
        <path d="M18 26 l6 4 M24 26 l-6 4 M32 26 l6 4 M38 26 l-6 4" stroke="var(--kiko-ink)" stroke-width="2" stroke-linecap="round" />
      </template>
      <g v-else class="kiko-pupils">
        <circle :cx="mood === 'thinking' ? 22 : 21" :cy="mood === 'thinking' ? 27 : 28" :r="mood === 'caution' ? 3.6 : 3.2" fill="var(--kiko-ink)" />
        <circle :cx="mood === 'thinking' ? 36 : 35" :cy="mood === 'thinking' ? 27 : 28" :r="mood === 'caution' ? 3.6 : 3.2" fill="var(--kiko-ink)" />
      </g>

      <path d="M25 35 L28 39 L31 35Z" fill="var(--accent)" />

      <!-- caution: wings held low, "hold on" -->
      <path v-if="mood === 'caution'" d="M8 40 q6 4 10 0 M48 40 q-6 4 -10 0" stroke="var(--primary)" stroke-width="4" fill="none" stroke-linecap="round" />
      <!-- ready: holding the test paper -->
      <g v-if="mood === 'ready'">
        <rect x="34" y="40" width="14" height="10" rx="2" fill="var(--kiko-eye)" stroke="var(--primary)" stroke-width="1.5" />
        <path d="M37 44 h8 M37 47 h5" stroke="var(--primary)" stroke-width="1.2" />
      </g>
      <!-- proud: sparkle -->
      <path v-if="mood === 'proud'" class="kiko-sparkle" d="M8 4 l1.5 4 4 1.5 -4 1.5 -1.5 4 -1.5 -4 -4 -1.5 4 -1.5z" fill="var(--accent)" />
    </g>
  </svg>
</template>

<style scoped>
.kiko-body, .kiko-wing, .kiko-pupils { transform-box: fill-box; }
.kiko-tilt .kiko-body { transform-origin: 50% 90%; transform: rotate(-8deg); }

/* idle loops (removed after 10s, off with reduced motion) */
.kiko-idle .kiko-pupils { transform-origin: center; animation: kiko-blink 4s infinite; }
.kiko-idle:not(.kiko-tilt) .kiko-body { animation: kiko-bob 3s ease-in-out infinite; }

/* one-shot entrances */
.kiko-enter-greet .kiko-wing { transform-origin: 100% 20%; animation: kiko-wave 450ms ease-in-out 2; }
.kiko-enter-happy, .kiko-enter-proud { animation: kiko-hop 600ms var(--ease-enter) 1; }
.kiko-enter-encourage { animation: kiko-nod 700ms ease-in-out 1; }

@keyframes kiko-blink { 0%, 92%, 100% { transform: scaleY(1); } 95% { transform: scaleY(.1); } }
@keyframes kiko-bob { 50% { transform: translateY(-3px); } }
@keyframes kiko-wave { 50% { transform: rotate(-30deg); } }
@keyframes kiko-hop { 30% { transform: translateY(-8px); } 60% { transform: translateY(0); } }
@keyframes kiko-nod { 40% { transform: translateY(3px); } }
</style>
