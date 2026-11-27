<script setup>
import { computed, onBeforeUnmount, onMounted, ref, toRef } from 'vue'
import { RISK_META, resolveLevel } from '@/design/risk'
import { useCountUp } from '@/composables/useCountUp'
import { useReducedMotion } from '@/composables/useReducedMotion'

const props = defineProps({
  score: { type: Number, required: true }, // 0–100
  level: { type: String, required: true }, // from API risk_level (override-aware)
})
const emit = defineEmits(['done'])

const DURATION = 1400
const ARC = Math.PI * 60 // length of the half-circle path below
const meta = computed(() => RISK_META[resolveLevel(props.level, props.score)])
const { value, start } = useCountUp(toRef(props, 'score'), { duration: DURATION })
const offset = computed(() => ARC * (1 - Math.min(Math.max(value.value, 0), 100) / 100))
const label = computed(() => `Skor risiko ${props.score} dari 100, kategori ${meta.value.short}`)
const announced = ref('')

const reduced = useReducedMotion()
let timer
function finish() {
  announced.value = `${meta.value.label}, skor ${props.score}`
  emit('done')
}
onMounted(() => {
  start()
  if (reduced.value) finish()
  else timer = setTimeout(finish, DURATION)
})
onBeforeUnmount(() => clearTimeout(timer))
</script>

<template>
  <div class="flex flex-col items-center">
    <svg role="img" :aria-label="label" viewBox="0 0 150 90" class="w-40 lg:w-48">
      <path d="M15 80 A60 60 0 0 1 135 80" fill="none" stroke="var(--border)" stroke-width="12" stroke-linecap="round" />
      <path
        data-arc
        d="M15 80 A60 60 0 0 1 135 80"
        fill="none"
        :stroke="`var(${meta.cssVar}-shape)`"
        stroke-width="12"
        stroke-linecap="round"
        :stroke-dasharray="ARC"
        :stroke-dashoffset="offset"
      />
      <text x="75" y="76" text-anchor="middle" font-size="28" font-weight="800" fill="var(--text)" aria-hidden="true">
        {{ Math.round(value) }}
      </text>
    </svg>
    <span class="sr-only" aria-live="polite">{{ announced }}</span>
  </div>
</template>
