<script setup>
import { CircleAlert, CircleCheck, Info, X } from 'lucide-vue-next'

const props = defineProps({
  type: { type: String, default: 'info' }, // success | info | error
  message: { type: String, required: true },
})
defineEmits(['close'])

const meta = {
  success: { icon: CircleCheck, color: 'text-risk-low' },
  info: { icon: Info, color: 'text-primary' },
  error: { icon: CircleAlert, color: 'text-error' },
}
const m = meta[props.type] ?? meta.info
</script>

<template>
  <div
    :role="type === 'error' ? 'alert' : 'status'"
    :aria-live="type === 'error' ? 'assertive' : 'polite'"
    class="flex items-start gap-3 rounded-md border border-border bg-surface p-3 shadow-raised"
  >
    <component :is="m.icon" :size="20" :class="m.color" class="mt-0.5 shrink-0" aria-hidden="true" />
    <p class="flex-1 text-sm">{{ message }}</p>
    <button type="button" aria-label="Tutup" class="-m-2 inline-flex min-h-11 min-w-11 items-center justify-center text-text-muted" @click="$emit('close')">
      <X :size="18" aria-hidden="true" />
    </button>
  </div>
</template>
