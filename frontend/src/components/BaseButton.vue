<script setup>
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { LoaderCircle } from 'lucide-vue-next'

const props = defineProps({
  variant: { type: String, default: 'primary' }, // primary | secondary | ghost
  size: { type: String, default: 'md' }, // md | lg
  loading: { type: Boolean, default: false },
  disabled: { type: Boolean, default: false },
  block: { type: Boolean, default: false },
  to: { type: String, default: undefined },
  type: { type: String, default: 'button' },
})
defineEmits(['click'])

const variants = {
  primary: 'bg-primary text-on-primary hover:brightness-110',
  secondary: 'border-[1.5px] border-primary text-primary hover:bg-surface-muted',
  ghost: 'text-primary hover:bg-surface-muted',
}
const sizes = { md: 'min-h-11 px-4 text-sm', lg: 'min-h-12 px-6 text-base' }

const classes = computed(() => [
  'relative inline-flex items-center justify-center gap-2 rounded-md font-bold',
  'transition-[transform,filter,background-color] duration-[var(--dur-micro)] active:scale-[.96]',
  'disabled:cursor-not-allowed disabled:opacity-60 disabled:active:scale-100',
  variants[props.variant] ?? variants.primary,
  sizes[props.size] ?? sizes.md,
  props.block ? 'w-full' : '',
])
</script>

<template>
  <RouterLink v-if="to && !disabled && !loading" :to="to" :class="classes"><slot /></RouterLink>
  <button
    v-else
    :type="type"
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
