<script setup>
import { nextTick, ref } from 'vue'
import { radioKeydown } from '@/composables/radioKeys'

// 1–5 agreement scale for one SUS statement. Each choice has an accessible name ("1 · Sangat tidak setuju").
const props = defineProps({
  modelValue: { type: Number, default: null },
  label: { type: String, required: true },
  name: { type: String, required: true },
})
const emit = defineEmits(['update:modelValue'])

const SCALE = ['Sangat tidak setuju', 'Tidak setuju', 'Netral', 'Setuju', 'Sangat setuju']
const buttons = ref([])
const tabStop = () => (props.modelValue ? props.modelValue - 1 : 0)

async function select(i, focus = false) {
  emit('update:modelValue', i + 1)
  if (focus) {
    await nextTick()
    buttons.value[i]?.focus()
  }
}
</script>

<template>
  <div>
    <div role="radiogroup" :aria-label="label" class="grid grid-cols-5 gap-2">
      <button
        v-for="(text, i) in SCALE"
        :key="i"
        ref="buttons"
        type="button"
        role="radio"
        :name="name"
        :aria-checked="modelValue === i + 1 ? 'true' : 'false'"
        :aria-label="`${i + 1} · ${text}`"
        :tabindex="i === tabStop() ? 0 : -1"
        class="min-h-11 rounded-md border-2 text-base font-bold transition-colors duration-[var(--dur-micro)]"
        :class="modelValue === i + 1 ? 'border-primary bg-primary text-on-primary' : 'border-border bg-surface hover:border-primary-soft'"
        @click="select(i)"
        @keydown="radioKeydown($event, i, SCALE.length, select)"
      >
        {{ i + 1 }}
      </button>
    </div>
    <div class="mt-1 flex justify-between text-xs text-text-muted" aria-hidden="true">
      <span>{{ SCALE[0] }}</span><span>{{ SCALE[4] }}</span>
    </div>
  </div>
</template>
