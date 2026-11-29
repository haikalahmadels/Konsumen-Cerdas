<script setup>
import { vSpotlight } from '@/directives/motion'

defineProps({ variant: { type: String, default: 'default' } }) // default | muted | interactive
</script>

<template>
  <div
    v-spotlight
    class="rounded-lg p-4 md:p-5"
    :class="{
      'bg-surface/80 shadow-card backdrop-blur-sm dark:border dark:border-border': variant !== 'muted',
      'bg-surface-muted': variant === 'muted',
      'cursor-pointer transition-[transform,box-shadow,border-color] duration-[var(--dur-base)] hover:-translate-y-1 hover:shadow-raised dark:hover:border-primary/40': variant === 'interactive',
    }"
  >
    <slot />
  </div>
</template>
