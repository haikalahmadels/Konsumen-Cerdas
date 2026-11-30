<script setup>
import { Check, X } from 'lucide-vue-next'

defineProps({
  label: { type: String, required: true },
  selected: { type: Boolean, default: false },
  state: { type: String, default: '' }, // '' | correct | incorrect (after answering)
})
</script>

<template>
  <div
    role="radio"
    :aria-checked="selected ? 'true' : 'false'"
    :data-selected="selected ? 'true' : undefined"
    class="press flex min-h-11 items-center gap-3 rounded-md border-2 bg-surface/70 px-4 py-3 text-sm backdrop-blur-sm transition-[border-color,box-shadow,background-color] duration-[var(--dur-base)]"
    :class="[
      state === 'correct' ? 'border-risk-low-shape' : state === 'incorrect' ? 'border-risk-high-shape' : selected ? 'border-primary bg-primary/10 shadow-[0_0_0_4px_color-mix(in_srgb,var(--primary)_18%,transparent),0_10px_28px_-14px_var(--primary)]' : 'border-border hover:border-primary-soft hover:bg-surface',
    ]"
  >
    <span
      class="inline-flex size-5 shrink-0 items-center justify-center rounded-full border-2"
      :class="selected ? 'border-primary bg-primary text-on-primary' : 'border-border'"
      aria-hidden="true"
    >
      <Check v-if="selected && state !== 'incorrect'" :size="12" class="kc-pop" />
      <X v-else-if="state === 'incorrect'" :size="12" />
    </span>
    <span class="flex-1">{{ label }}</span>
  </div>
</template>

<style scoped>
.kc-pop { animation: kc-pop var(--dur-base) var(--ease-enter); }
@keyframes kc-pop { from { transform: scale(0); } }
</style>
