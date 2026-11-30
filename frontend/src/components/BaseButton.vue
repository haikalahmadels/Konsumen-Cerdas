<script setup>
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { LoaderCircle } from 'lucide-vue-next'
import { vMagnetic } from '@/directives/motion'

const props = defineProps({
  variant: { type: String, default: 'primary' }, // primary | secondary | ghost | danger | danger-ghost
  size: { type: String, default: 'md' }, // md | lg
  loading: { type: Boolean, default: false },
  disabled: { type: Boolean, default: false },
  block: { type: Boolean, default: false },
  to: { type: String, default: undefined },
  type: { type: String, default: 'button' },
  magnetic: { type: Boolean, default: false }, // hero calls to action only
})
defineEmits(['click'])

const variants = {
  primary: 'btn-glow bg-primary text-on-primary hover:brightness-110',
  secondary: 'border-[1.5px] border-primary/70 bg-surface/40 text-primary backdrop-blur hover:border-primary hover:bg-surface-muted',
  ghost: 'text-primary hover:bg-surface-muted',
  danger: 'bg-danger text-on-danger shadow-[0_0_24px_-8px_rgb(220_38_38/.6)] hover:brightness-110',
  'danger-ghost': 'text-danger-text hover:bg-danger/15',
}
const sizes = { md: 'min-h-11 px-4 text-sm', lg: 'min-h-12 px-6 text-base' }

const classes = computed(() => [
  'relative inline-flex items-center justify-center gap-2 rounded-md font-bold',
  'press transition-[filter,background-color,border-color,box-shadow] duration-[var(--dur-micro)]',
  'disabled:cursor-not-allowed disabled:opacity-60 disabled:active:scale-100',
  variants[props.variant] ?? variants.primary,
  sizes[props.size] ?? sizes.md,
  props.block ? 'w-full' : '',
])
</script>

<template>
  <RouterLink v-if="to && !disabled && !loading" v-magnetic="magnetic ? 0.3 : 0" :to="to" :class="classes"><slot /></RouterLink>
  <button
    v-else
    :type="type"
    v-magnetic="magnetic ? 0.3 : 0"
    :class="classes"
    :disabled="disabled || loading"
    :aria-busy="loading ? 'true' : undefined"
    @click="$emit('click', $event)"
  >
    <!-- keep the label in layout while loading so width does not change -->
    <span :class="loading ? 'invisible' : ''" class="inline-flex items-center gap-2"><slot /></span>
    <LoaderCircle v-if="loading" :size="18" class="absolute animate-spin" aria-hidden="true" />
  </button>
</template>
