<script setup>
import { computed, nextTick, ref } from 'vue'
import { radioKeydown } from '@/composables/radioKeys'

// Single-select filter chips (radio group). Chips wrap instead of clipping (UI/UX Pro Max: chip reflow).
const props = defineProps({
  modelValue: { type: [String, Number, null], default: null },
  options: { type: Array, required: true }, // { value, label }[]
  label: { type: String, required: true },
})
const emit = defineEmits(['update:modelValue'])

const chips = ref([])
const selected = computed(() => Math.max(props.options.findIndex((o) => o.value === props.modelValue), 0))

async function select(i, focus = false) {
  emit('update:modelValue', props.options[i].value)
  if (focus) {
    await nextTick()
    chips.value[i]?.focus()
  }
}
</script>

<template>
  <div role="radiogroup" :aria-label="label" class="flex flex-wrap gap-2">
    <button
      v-for="(o, i) in options"
      :key="String(o.value)"
      ref="chips"
      type="button"
      role="radio"
      :aria-checked="i === selected ? 'true' : 'false'"
      :tabindex="i === selected ? 0 : -1"
      class="inline-flex min-h-11 items-center rounded-full border px-4 text-sm font-semibold transition-colors duration-[var(--dur-micro)]"
      :class="i === selected ? 'border-primary bg-primary text-on-primary' : 'border-border bg-surface text-text-muted hover:border-primary-soft'"
      @click="select(i)"
      @keydown="radioKeydown($event, i, options.length, select)"
    >
      {{ o.label }}
    </button>
  </div>
</template>
